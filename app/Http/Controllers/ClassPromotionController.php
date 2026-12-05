<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassLevel;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudentClassroomHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassPromotionController extends Controller
{
    /**
     * Display Class Promotion & Graduation management page.
     */
    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->orderBy('semester', 'asc')->get();
        $activeAcademicYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        // Unique yearly academic years for annual entities
        $uniqueAcademicYears = $academicYears->groupBy('name')->map(function ($group) {
            $activeInGroup = $group->firstWhere('is_active', true);
            $chosen = $activeInGroup ?: $group->first();
            $chosen->has_active = (bool) $activeInGroup;
            return $chosen;
        })->values();

        $sourceYearId = $request->get('source_year_id', $activeAcademicYear?->id);
        $sourceYear = $academicYears->firstWhere('id', $sourceYearId) ?? $activeAcademicYear;
        $matchingSourceIds = $sourceYear ? $academicYears->where('name', $sourceYear->name)->pluck('id') : ($sourceYearId ? [$sourceYearId] : []);

        // Classrooms in source academic year
        $sourceClassrooms = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])
            ->where('classrooms.is_active', true)
            ->whereIn('classrooms.academic_year_id', $matchingSourceIds)
            ->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
            ->orderBy('class_levels.order', 'asc')
            ->orderBy('classrooms.code', 'asc')
            ->orderBy('classrooms.name', 'asc')
            ->select('classrooms.*')
            ->get();

        // All active classrooms across all academic years for target selection
        $allClassrooms = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])
            ->where('classrooms.is_active', true)
            ->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
            ->orderBy('classrooms.academic_year_id', 'desc')
            ->orderBy('class_levels.order', 'asc')
            ->orderBy('classrooms.code', 'asc')
            ->orderBy('classrooms.name', 'asc')
            ->select('classrooms.*')
            ->get();

        // Grade 9 classrooms for graduation tab (SMP)
        $grade9Classrooms = $sourceClassrooms->filter(function ($c) {
            return ($c->classLevel && ($c->classLevel->order == 3 || $c->classLevel->order == 9 || $c->classLevel->code == '9' || str_contains($c->classLevel->name, '9'))) 
                || str_starts_with($c->code, '9') 
                || str_starts_with($c->name, '9');
        });

        $classLevels = ClassLevel::orderBy('order')->get();

        return mobile_view('admin.promotions.index', [
            'academicYears' => $uniqueAcademicYears,
            'activeAcademicYear' => $activeAcademicYear,
            'sourceYear' => $sourceYear,
            'sourceClassrooms' => $sourceClassrooms,
            'allClassrooms' => $allClassrooms,
            'grade9Classrooms' => $grade9Classrooms,
            'grade6Classrooms' => $grade9Classrooms, // compatibility alias
            'classLevels' => $classLevels
        ]);
    }

    /**
     * Fetch active students in a classroom for promotion table (JSON).
     */
    public function getStudents(Request $request): JsonResponse
    {
        $classroomId = $request->get('classroom_id');
        if (!$classroomId) {
            return response()->json(['success' => false, 'message' => 'Rombel belum dipilih.', 'students' => []]);
        }

        $classroom = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])->find($classroomId);
        if (!$classroom) {
            return response()->json(['success' => false, 'message' => 'Rombel tidak ditemukan.', 'students' => []]);
        }

        $students = Student::where('classroom_id', $classroomId)
            ->where('status', 'aktif')
            ->orderBy('full_name', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'classroom' => $classroom,
            'students' => $students,
            'total' => $students->count(),
        ]);
    }

    /**
     * Process Batch Class Promotion / Roll-over.
     */
    public function promote(Request $request): JsonResponse
    {
        $request->validate([
            'source_classroom_id' => 'required|exists:classrooms,id',
            'target_academic_year_id' => 'required|exists:academic_years,id',
            'default_target_classroom_id' => 'nullable|exists:classrooms,id',
            'students' => 'required|array|min:1',
            'students.*.student_id' => 'required|exists:students,id',
            'students.*.action' => 'required|in:promote,stay,transfer_out',
            'students.*.target_classroom_id' => 'nullable|exists:classrooms,id',
        ]);

        $sourceClassroom = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])->findOrFail($request->source_classroom_id);
        $targetAcademicYear = AcademicYear::findOrFail($request->target_academic_year_id);
        $defaultTargetClassroom = $request->default_target_classroom_id ? Classroom::with(['classLevel', 'homeroomTeacher'])->find($request->default_target_classroom_id) : null;

        $promotedCount = 0;
        $stayedCount = 0;
        $transferredCount = 0;

        DB::beginTransaction();
        try {
            foreach ($request->students as $item) {
                $student = Student::findOrFail($item['student_id']);
                $action = $item['action'];
                $customTargetId = !empty($item['target_classroom_id']) ? $item['target_classroom_id'] : null;

                if ($action === 'promote') {
                    $targetClassroomId = $customTargetId ?: $defaultTargetClassroom?->id;
                    if (!$targetClassroomId) {
                        throw new \Exception("Rombel tujuan belum dipilih untuk siswa {$student->full_name}.");
                    }

                    $destClassroom = Classroom::with(['classLevel', 'homeroomTeacher'])->findOrFail($targetClassroomId);

                    // 1. Close out existing history in source academic year with GPK snapshot
                    StudentClassroomHistory::where('student_id', $student->id)
                        ->where('academic_year_id', $sourceClassroom->academic_year_id)
                        ->update([
                            'status' => 'naik_kelas',
                            'end_date' => now()->toDateString(),
                            'gpk_teacher_name' => $student->gpkTeacher?->name,
                        ]);

                    // 2. Update Student model
                    $student->update([
                        'classroom_id' => $destClassroom->id,
                        'academic_year_id' => $targetAcademicYear->id,
                        'status' => 'aktif',
                    ]);

                    // 3. Create or update new history record in target academic year with snapshot
                    StudentClassroomHistory::updateOrCreate([
                        'student_id' => $student->id,
                        'academic_year_id' => $targetAcademicYear->id,
                    ], [
                        'classroom_id' => $destClassroom->id,
                        'grade_level' => $destClassroom->classLevel?->name ?? ($destClassroom->classLevel?->order ? 'Kelas ' . $destClassroom->classLevel->order : substr($destClassroom->name, 0, 1)),
                        'classroom_name' => $destClassroom->name,
                        'homeroom_teacher_name' => $destClassroom->homeroomTeacher?->name,
                        'gpk_teacher_name' => $student->gpkTeacher?->name,
                        'status' => 'aktif',
                        'start_date' => now()->toDateString(),
                        'notes' => "Naik kelas dari {$sourceClassroom->name}",
                    ]);

                    $promotedCount++;
                } elseif ($action === 'stay') {
                    // Tinggal kelas / repeat
                    $stayTargetClassroomId = $customTargetId ?: $sourceClassroom->id;
                    $destClassroom = Classroom::with(['classLevel', 'homeroomTeacher'])->find($stayTargetClassroomId) ?: $sourceClassroom;

                    // 1. Close out existing history
                    StudentClassroomHistory::where('student_id', $student->id)
                        ->where('academic_year_id', $sourceClassroom->academic_year_id)
                        ->update([
                            'status' => 'tinggal_kelas',
                            'end_date' => now()->toDateString(),
                            'gpk_teacher_name' => $student->gpkTeacher?->name,
                        ]);

                    // 2. Update Student model
                    $student->update([
                        'classroom_id' => $destClassroom->id,
                        'academic_year_id' => $targetAcademicYear->id,
                        'status' => 'aktif',
                    ]);

                    // 3. Create new history record
                    StudentClassroomHistory::updateOrCreate([
                        'student_id' => $student->id,
                        'academic_year_id' => $targetAcademicYear->id,
                    ], [
                        'classroom_id' => $destClassroom->id,
                        'grade_level' => $destClassroom->classLevel?->name ?? ($destClassroom->classLevel?->order ? 'Kelas ' . $destClassroom->classLevel->order : substr($destClassroom->name, 0, 1)),
                        'classroom_name' => $destClassroom->name,
                        'homeroom_teacher_name' => $destClassroom->homeroomTeacher?->name,
                        'gpk_teacher_name' => $student->gpkTeacher?->name,
                        'status' => 'aktif',
                        'start_date' => now()->toDateString(),
                        'notes' => "Tinggal kelas / mengulang di {$destClassroom->name}",
                    ]);

                    $stayedCount++;
                } elseif ($action === 'transfer_out') {
                    // Mutasi keluar
                    StudentClassroomHistory::where('student_id', $student->id)
                        ->where('academic_year_id', $sourceClassroom->academic_year_id)
                        ->update([
                            'status' => 'mutasi_keluar',
                            'end_date' => now()->toDateString(),
                        ]);

                    $student->update([
                        'status' => 'mutasi',
                        'notes' => 'Mutasi keluar pada pergantian tahun ajaran ' . $targetAcademicYear->name,
                    ]);

                    $transferredCount++;
                }
            }

            DB::commit();

            $this->syncStudentsToParentPortal(collect($request->students)->pluck('student_id')->all());

            $message = "Proses berhasil! {$promotedCount} siswa naik kelas";
            if ($stayedCount > 0) $message .= ", {$stayedCount} siswa tinggal kelas";
            if ($transferredCount > 0) $message .= ", {$transferredCount} siswa mutasi keluar";
            $message .= " ke Tahun Ajaran {$targetAcademicYear->name}.";

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses kenaikan kelas: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process Grade 6 Graduation.
     */
    public function graduate(Request $request): JsonResponse
    {
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'graduation_year' => 'nullable|string|max:20',
            'students' => 'required|array|min:1',
            'students.*.student_id' => 'required|exists:students,id',
            'students.*.diploma_number' => 'nullable|string|max:100',
        ]);

        $classroom = Classroom::with(['academicYear'])->findOrFail($request->classroom_id);
        $academicYearId = $request->academic_year_id ?: $classroom->academic_year_id;
        $academicYear = AcademicYear::find($academicYearId) ?: $classroom->academicYear;
        $gradYearString = $request->graduation_year ?: ($academicYear ? $academicYear->name : date('Y'));
        $graduatedCount = 0;

        DB::beginTransaction();
        try {
            foreach ($request->students as $item) {
                $student = Student::findOrFail($item['student_id']);
                $diplomaNumber = !empty($item['diploma_number']) ? trim($item['diploma_number']) : null;

                // 1. Update Student status to 'lulus' and link to graduation academic year
                $student->update([
                    'status' => 'lulus',
                    'academic_year_id' => $academicYearId,
                    'graduation_year' => $gradYearString,
                    'diploma_number' => $diplomaNumber,
                ]);

                // 2. Update StudentClassroomHistory
                StudentClassroomHistory::where('student_id', $student->id)
                    ->where('classroom_id', $classroom->id)
                    ->update([
                        'status' => 'lulus',
                        'end_date' => now()->toDateString(),
                        'notes' => "Lulus Tahun Ajaran {$gradYearString}" . ($diplomaNumber ? " (No. Ijazah: {$diplomaNumber})" : ""),
                    ]);

                $graduatedCount++;
            }

            DB::commit();

            $this->syncStudentsToParentPortal(collect($request->students)->pluck('student_id')->all(), now()->toDateTimeString());

            return response()->json([
                'success' => true,
                'message' => "Proses kelulusan selesai! {$graduatedCount} siswa rombel {$classroom->name} berhasil diluluskan (Tahun Ajaran {$gradYearString}).",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses kelulusan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sinkronisasi instan perubahan kenaikan kelas / kelulusan ke Portal Wali Murid (sans_parent).
     */
    private function syncStudentsToParentPortal(array $studentIds, ?string $graduatedAt = null): void
    {
        if (empty($studentIds)) {
            return;
        }

        try {
            $students = Student::whereIn('id', $studentIds)->get();
            $classrooms = DB::table('classrooms')->select('id', 'code', 'name')->get()->keyBy('id');
            $academicYearNames = DB::table('academic_years')->pluck('name', 'id');

            foreach ($students as $student) {
                if (empty($student->nis)) {
                    continue;
                }

                $cls = $student->classroom_id ? ($classrooms[$student->classroom_id] ?? null) : null;
                $formattedClassroom = null;
                if ($cls) {
                    $code = trim((string) ($cls->code ?? ''));
                    $name = trim((string) ($cls->name ?? ''));
                    $formattedClassroom = ($code !== '' && $name !== '' && stripos($name, $code) === false)
                        ? "{$code} {$name}"
                        : ($name ?: $code);
                }

                $rawStatus = strtolower(trim((string) $student->status));
                $normalizedStatus = match (true) {
                    in_array($rawStatus, ['lulus', 'graduated', 'alumni'], true) => 'graduated',
                    in_array($rawStatus, ['mutasi', 'mutasi_keluar', 'keluar', 'drop_out', 'nonaktif', 'non_aktif'], true) => 'moved',
                    default => 'active',
                };

                $payload = [
                    'classroom' => $formattedClassroom,
                    'academic_year' => $student->academic_year_id ? ($academicYearNames[$student->academic_year_id] ?? null) : null,
                    'status' => $normalizedStatus,
                    'graduation_year' => $student->graduation_year,
                    'diploma_number' => $student->diploma_number,
                    'continued_school' => $student->continued_school,
                    'updated_at' => now(),
                ];

                if ($normalizedStatus === 'graduated') {
                    $payload['graduated_at'] = $graduatedAt ?: now();
                } elseif ($normalizedStatus === 'active') {
                    $payload['graduated_at'] = null;
                }

                DB::connection('sans_parent')->table('students')
                    ->where('unit', 'smp')
                    ->where('nis', $student->nis)
                    ->update(array_filter($payload, fn ($val, $key) => $val !== null || ($key === 'graduated_at' && $normalizedStatus === 'active'), ARRAY_FILTER_USE_BOTH));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
