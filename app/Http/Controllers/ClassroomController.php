<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassLevel;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\HomeroomAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    /**
     * Display a listing of classrooms with student statistics.
     */
    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->orderBy('semester', 'asc')->get();
        $activeYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        // Unique yearly academic years for annual entities (Rombel)
        $uniqueAcademicYears = $academicYears->groupBy('name')->map(function ($group) {
            $activeInGroup = $group->firstWhere('is_active', true);
            $chosen = $activeInGroup ?: $group->first();
            $chosen->has_active = (bool) $activeInGroup;
            return $chosen;
        })->values();

        // Always filter per Tapel, defaulting to currently active Tapel
        $selectedYearId = $request->filled('academic_year_id')
            ? (int) $request->get('academic_year_id')
            : ($activeYear?->id ?? null);

        $selectedYear = $academicYears->firstWhere('id', $selectedYearId) ?? $activeYear;
        $selectedYearName = $selectedYear?->name;
        $matchingYearIds = $academicYears->where('name', $selectedYearName)->pluck('id');

        $query = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])
            ->withCount(['students as active_students_count' => function ($q) {
                $q->where('status', 'aktif');
            }]);

        if ($matchingYearIds->isNotEmpty()) {
            $query->whereIn('academic_year_id', $matchingYearIds);
        }

        if ($classLevelId = $request->get('class_level_id')) {
            if ($classLevelId !== 'all') {
                $query->where('class_level_id', $classLevelId);
            }
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $classrooms = $query->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
            ->orderBy('class_levels.order', 'asc')
            ->orderBy('classrooms.code', 'asc')
            ->orderBy('classrooms.name', 'asc')
            ->select('classrooms.*')
            ->get();

        // Calculate statistics
        $totalClassrooms = $classrooms->count();
        $totalCapacity = $classrooms->sum('capacity');
        $totalEnrolled = $classrooms->sum('active_students_count');
        $occupancyRate = $totalCapacity > 0 ? round(($totalEnrolled / $totalCapacity) * 100, 1) : 0;

        $stats = [
            'total_classrooms' => $totalClassrooms,
            'total_capacity' => $totalCapacity,
            'total_enrolled' => $totalEnrolled,
            'occupancy_rate' => $occupancyRate,
        ];

        $classLevels = ClassLevel::orderBy('order')->get();
        
        $schoolUnit = config('app.school_unit');
        $teachers = Employee::where('status', 'Active')
            ->where(function ($q) {
                $q->whereHas('employeeType', function ($typeQ) {
                    $typeQ->where('code', 'teacher')
                          ->orWhere('name', 'like', '%guru%')
                          ->orWhere('name', 'like', '%pendidik%');
                })
                ->orWhere('position', 'like', '%guru%')
                ->orWhere('position', 'like', '%wali kelas%');
            })
            ->when($schoolUnit, function ($q) use ($schoolUnit) {
                $q->where(function ($sub) use ($schoolUnit) {
                    $sub->where('unit', $schoolUnit)->orWhereNull('unit');
                });
            })
            ->select(['id', 'name', 'front_title', 'back_title', 'photo', 'position'])
            ->orderBy('name')
            ->get();

        return mobile_view('admin.classrooms.index', compact(
            'classrooms',
            'stats',
            'classLevels',
            'academicYears',
            'uniqueAcademicYears',
            'teachers',
            'selectedYearId',
            'selectedYear'
        ));
    }

    /**
     * Get list of students in specific classroom (JSON).
     */
    public function students($id): JsonResponse
    {
        $classroom = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])->findOrFail($id);
        $students = $classroom->students()->with('spmbCandidate')->orderBy('full_name')->get();

        return response()->json([
            'success' => true,
            'classroom' => $classroom,
            'students' => $students,
            'count' => $students->count(),
        ]);
    }

    /**
     * Store new classroom.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50',
            'class_level_id' => 'required|exists:class_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'homeroom_teacher_id' => 'nullable|exists:employees,id',
            'capacity' => 'required|integer|min:1|max:100',
            'description' => 'nullable|string',
        ]);

        $classroom = Classroom::create($validated);
        $this->syncHomeroomAssignment($classroom);

        return response()->json([
            'success' => true,
            'message' => "Rombel {$classroom->full_name} berhasil dibuat.",
            'classroom' => $classroom,
        ]);
    }

    /**
     * Update classroom.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $classroom = Classroom::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50',
            'class_level_id' => 'required|exists:class_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'homeroom_teacher_id' => 'nullable|exists:employees,id',
            'capacity' => 'required|integer|min:1|max:100',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $classroom->update($validated);
        $this->syncHomeroomAssignment($classroom);

        return response()->json([
            'success' => true,
            'message' => "Rombel {$classroom->full_name} berhasil diperbarui.",
            'classroom' => $classroom,
        ]);
    }

    /**
     * Delete classroom.
     */
    public function destroy($id): JsonResponse
    {
        $classroom = Classroom::findOrFail($id);
        
        $activeCount = $classroom->students()->where('status', 'aktif')->count();
        if ($activeCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Rombel tidak dapat dihapus karena masih memiliki {$activeCount} siswa aktif. Pindahkan siswa terlebih dahulu.",
            ], 422);
        }

        // Clean up linked homeroom assignments
        HomeroomAssignment::where('classroom_id', $classroom->id)->delete();

        $name = $classroom->name;
        $classroom->delete();

        return response()->json([
            'success' => true,
            'message' => "Rombel {$name} berhasil dihapus.",
        ]);
    }

    /**
     * Synchronize classroom homeroom teacher with HomeroomAssignment table.
     */
    protected function syncHomeroomAssignment(Classroom $classroom): void
    {
        if (!empty($classroom->homeroom_teacher_id)) {
            // Update or create active wali_kelas assignment for this classroom & academic year
            $assignment = HomeroomAssignment::updateOrCreate(
                [
                    'academic_year_id' => $classroom->academic_year_id,
                    'classroom_id' => $classroom->id,
                    'role' => 'wali_kelas',
                ],
                [
                    'class_level_id' => $classroom->class_level_id,
                    'employee_id' => $classroom->homeroom_teacher_id,
                    'is_active' => true,
                    'semester' => 'all',
                ]
            );

            // Ensure no other teacher is simultaneously active as wali_kelas for this classroom
            HomeroomAssignment::where('academic_year_id', $classroom->academic_year_id)
                ->where('classroom_id', $classroom->id)
                ->where('role', 'wali_kelas')
                ->where('id', '!=', $assignment->id)
                ->update(['is_active' => false]);
        } else {
            // Teacher cleared: remove active wali_kelas assignment
            HomeroomAssignment::where('academic_year_id', $classroom->academic_year_id)
                ->where('classroom_id', $classroom->id)
                ->where('role', 'wali_kelas')
                ->delete();
        }
    }
}
