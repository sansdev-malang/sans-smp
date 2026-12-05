<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\StudentAttendance;
use App\Models\StudentPermit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPermitController extends Controller
{
    /**
     * Menampilkan daftar permohonan izin siswa dari portal wali murid.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdminUser = $user && (
            $user->hasRole('super_admin') || 
            $user->hasRole('admin_sd') || 
            $user->hasRole('admin_paud') || 
            $user->hasRole('admin_smp') || 
            $user->hasRole('kepala_sekolah') || 
            $user->hasRole('waka')
        );

        $assignedClassroomIds = [];
        if (!$isAdminUser && $user && $user->employee_id) {
            $fromAssignment = \App\Models\HomeroomAssignment::where('employee_id', $user->employee_id)
                ->where('is_active', true)
                ->pluck('classroom_id')
                ->toArray();
            $fromClassroom = Classroom::where('homeroom_teacher_id', $user->employee_id)->pluck('id')->toArray();
            $assignedClassroomIds = array_values(array_unique(array_filter(array_merge($fromAssignment, $fromClassroom))));
        }

        $classrooms = Classroom::where('is_active', true)
            ->when(!$isAdminUser, fn($q) => $q->whereIn('id', !empty($assignedClassroomIds) ? $assignedClassroomIds : [-1]))
            ->orderBy('name', 'asc')
            ->get();

        $selectedClassroomId = $request->get('classroom_id');
        $statusFilter = $request->get('status', 'all');

        $permitsQuery = StudentPermit::with(['student', 'classroom', 'approver'])
            ->when(!$isAdminUser, fn($q) => $q->whereIn('classroom_id', !empty($assignedClassroomIds) ? $assignedClassroomIds : [-1]))
            ->when($selectedClassroomId, fn($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderBy('created_at', 'desc');

        $permits = $permitsQuery->paginate(15)->withQueryString();

        $pendingCount = StudentPermit::when(!$isAdminUser, fn($q) => $q->whereIn('classroom_id', !empty($assignedClassroomIds) ? $assignedClassroomIds : [-1]))
            ->where('status', 'pending')
            ->count();

        return mobile_view('admin.student-permits.index', compact(
            'permits',
            'classrooms',
            'selectedClassroomId',
            'statusFilter',
            'pendingCount'
        ));
    }

    /**
     * Menyetujui permohonan izin siswa dan otomatis mengisi absensi kelas.
     */
    public function approve(Request $request, $id)
    {
        $permit = StudentPermit::findOrFail($id);

        $request->validate([
            'teacher_note' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($permit, $request) {
            $permit->update([
                'status' => 'approved',
                'teacher_note' => $request->input('teacher_note', 'Disetujui oleh wali kelas.'),
                'approved_by' => auth()->user()->employee_id ?? auth()->id(),
                'approved_at' => now(),
            ]);

            // Otomatisasi Absensi Kelas
            $start = Carbon::parse($permit->start_date);
            $end = Carbon::parse($permit->end_date);
            $statusChar = ($permit->type === 'sakit') ? 'S' : 'I';

            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                if ($date->isWeekend()) {
                    continue; // Skip akhir pekan
                }

                StudentAttendance::updateOrCreate(
                    [
                        'student_id' => $permit->student_id,
                        'date' => $date->format('Y-m-d'),
                    ],
                    [
                        'classroom_id' => $permit->classroom_id,
                        'academic_year_id' => $permit->academic_year_id,
                        'status' => $statusChar,
                        'notes' => '[Izin Digital: ' . ucfirst($permit->type) . '] ' . $permit->reason,
                        'recorded_by' => auth()->user()->employee_id ?? auth()->id(),
                    ]
                );
            }
        });

        return redirect()->back()->with('success', 'Surat izin siswa berhasil disetujui! Data absensi ananda telah otomatis terisi di kelas.');
    }

    /**
     * Menolak permohonan izin siswa.
     */
    public function reject(Request $request, $id)
    {
        $permit = StudentPermit::findOrFail($id);

        $request->validate([
            'teacher_note' => 'required|string|max:500',
        ]);

        $permit->update([
            'status' => 'rejected',
            'teacher_note' => $request->input('teacher_note'),
            'approved_by' => auth()->user()->employee_id ?? auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Pengajuan izin siswa telah ditolak dengan catatan.');
    }
}
