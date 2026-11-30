<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\DigitalPickup;
use App\Models\Setting;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DigitalPickupController extends Controller
{
    protected string $unit = 'smp';

    /**
     * Tampilan Monitoring Penjemputan Real-Time & Riwayat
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

        // Jika wali kelas, default filter ke kelas binaannya
        $assignedClassroomNames = [];
        if (!$isAdminUser && $user && $user->employee_id) {
            $fromAssignment = \App\Models\HomeroomAssignment::where('employee_id', $user->employee_id)
                ->where('is_active', true)
                ->pluck('classroom_id')
                ->toArray();
            $fromClassroom = Classroom::where('homeroom_teacher_id', $user->employee_id)->pluck('id')->toArray();
            $assignedClassroomIds = array_values(array_unique(array_filter(array_merge($fromAssignment, $fromClassroom))));
            $assignedClassroomNames = Classroom::whereIn('id', $assignedClassroomIds)->pluck('name')->toArray();
        }

        $classrooms = Classroom::where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $selectedDate = $request->get('date', now()->toDateString());
        $selectedClassroom = $request->get('classroom');
        $statusFilter = $request->get('status', 'active'); // 'active' (pending + called), 'all', 'completed', 'cancelled'
        $search = $request->get('search');

        // Query pickups
        $query = DigitalPickup::where('unit', $this->unit)
            ->whereDate('pickup_date', $selectedDate);

        if (!$isAdminUser && !empty($assignedClassroomNames) && !$request->has('classroom')) {
            $query->whereIn('classroom', $assignedClassroomNames);
        } elseif ($selectedClassroom) {
            $query->where('classroom', $selectedClassroom);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('picker_name', 'like', "%{$search}%")
                  ->orWhere('vehicle_plate', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->whereIn('status', ['pending', 'called']);
        } elseif ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        // Urutan: called paling atas, lalu pending, lalu completed
        $pickups = $query->orderByRaw("FIELD(status, 'called', 'pending', 'completed', 'cancelled')")
            ->orderBy('pickup_time_limit', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Rekap statistik hari ini untuk unit ini
        $todayDate = now()->toDateString();
        $stats = [
            'total' => DigitalPickup::where('unit', $this->unit)->whereDate('pickup_date', $todayDate)->count(),
            'pending' => DigitalPickup::where('unit', $this->unit)->whereDate('pickup_date', $todayDate)->where('status', 'pending')->count(),
            'called' => DigitalPickup::where('unit', $this->unit)->whereDate('pickup_date', $todayDate)->where('status', 'called')->count(),
            'completed' => DigitalPickup::where('unit', $this->unit)->whereDate('pickup_date', $todayDate)->where('status', 'completed')->count(),
        ];

        // Pengaturan speaker dari DB / Setting
        $speakerSetting = Setting::get('pickup_speaker_enabled', '1') === '1';

        // Ambil daftar siswa aktif untuk modal input jemput langsung di pos gerbang
        $activeStudents = Student::select('id', 'nis', 'full_name', 'classroom_id')
            ->with('classroom:id,name')
            ->orderBy('full_name', 'asc')
            ->get();

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Live-Search')) {
            return view('admin.digital-pickups.table', compact('pickups', 'stats'));
        }

        return view('admin.digital-pickups.index', compact(
            'pickups',
            'stats',
            'classrooms',
            'selectedDate',
            'selectedClassroom',
            'statusFilter',
            'search',
            'speakerSetting',
            'activeStudents'
        ));
    }

    /**
     * Pemanggilan Suara Speaker
     */
    public function call(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);

        $callerName = auth()->user()->name ?? 'Petugas Piket';

        $pickup->update([
            'status' => 'called',
            'called_at' => now(),
            'called_by' => $callerName,
            'call_count' => ($pickup->call_count ?? 0) + 1,
        ]);

        $penjemputInfo = '';
        if ($pickup->pickup_method === 'ojol') {
            $penjemputInfo = 'Ojek Online ' . ($pickup->picker_name ? $pickup->picker_name : '') . ($pickup->vehicle_plate ? ' dengan plat ' . $pickup->vehicle_plate : '');
        } elseif ($pickup->picker_name) {
            $penjemputInfo = 'penjemput atas nama ' . $pickup->picker_name;
        } else {
            $penjemputInfo = 'penjemput';
        }

        $speechText = "Panggilan penjemputan. Kepada siswa {$pickup->student_name}, kelas {$pickup->classroom}. {$penjemputInfo} telah tiba di gerbang penjemputan. Silakan menuju gerbang sekolah. Terima kasih.";

        return response()->json([
            'success' => true,
            'message' => "Panggilan untuk {$pickup->student_name} berhasil diaktifkan.",
            'speech_text' => $speechText,
            'called_at' => $pickup->called_at->format('H:i') . ' WIB',
            'called_by' => $pickup->called_by,
            'call_count' => $pickup->call_count,
            'status' => $pickup->status,
            'status_label' => $pickup->status_label,
        ]);
    }

    /**
     * Konfirmasi Manual 1-Klik Siswa Telah Dijemput
     */
    public function complete(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);

        $confirmerName = auth()->user()->name ?? 'Petugas Piket';

        $pickup->update([
            'status' => 'completed',
            'completed_at' => now(),
            'confirmed_by' => $confirmerName,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Siswa {$pickup->student_name} telah dikonfirmasi selesai dijemput.",
            'completed_at' => $pickup->completed_at->format('H:i') . ' WIB',
            'confirmed_by' => $pickup->confirmed_by,
            'status' => $pickup->status,
            'status_label' => $pickup->status_label,
        ]);
    }

    /**
     * Input Langsung Penjemputan di Pos Gerbang
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'pickup_method' => 'required|in:self,ojol,shuttle,other',
            'picker_name' => 'nullable|string|max:150',
            'vehicle_plate' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'call_immediately' => 'nullable|boolean',
        ]);

        $student = Student::with('classroom')->findOrFail($validated['student_id']);
        $todayDate = now()->toDateString();
        $currentTime = now()->format('H:i');

        $callImmediately = $request->boolean('call_immediately');
        $confirmerName = auth()->user()->name ?? 'Petugas Gerbang';

        $pickup = DigitalPickup::create([
            'student_id' => $student->id,
            'unit' => $this->unit,
            'nis' => $student->nis ?? '-',
            'student_name' => $student->full_name,
            'classroom' => $student->classroom?->name ?? 'Kelas',
            'user_id' => null,
            'parent_name' => $validated['picker_name'] ?? 'Penjemput Gerbang',
            'parent_phone' => null,
            'pickup_method' => $validated['pickup_method'],
            'picker_name' => $validated['picker_name'],
            'vehicle_plate' => $validated['vehicle_plate'] ? strtoupper($validated['vehicle_plate']) : null,
            'notes' => $validated['notes'],
            'pickup_date' => $todayDate,
            'pickup_time_limit' => $currentTime,
            'status' => $callImmediately ? 'called' : 'pending',
            'called_at' => $callImmediately ? now() : null,
            'called_by' => $callImmediately ? $confirmerName : null,
            'call_count' => $callImmediately ? 1 : 0,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data penjemputan berhasil dicatat.',
                'pickup' => $pickup,
            ]);
        }

        return redirect()->route('digital-pickups.index')->with('success', 'Data penjemputan siswa berhasil dicatat.');
    }

    /**
     * Ubah / Edit Data Penjemputan (Metode, Penjemput, Nopol, Waktu, Catatan)
     */
    public function update(Request $request, $id)
    {
        $pickup = DigitalPickup::findOrFail($id);

        $validated = $request->validate([
            'pickup_method' => 'required|in:self,ojol,shuttle,other',
            'picker_name' => 'nullable|string|max:150',
            'vehicle_plate' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'pickup_time_limit' => 'nullable|string|max:10',
            'status' => 'nullable|in:pending,called,completed,cancelled',
        ]);

        $pickup->update([
            'pickup_method' => $validated['pickup_method'],
            'picker_name' => $validated['picker_name'],
            'vehicle_plate' => $validated['vehicle_plate'] ? strtoupper($validated['vehicle_plate']) : null,
            'notes' => $validated['notes'],
            'pickup_time_limit' => $validated['pickup_time_limit'] ?: $pickup->pickup_time_limit,
            'status' => $validated['status'] ?? $pickup->status,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data penjemputan siswa berhasil diperbarui.',
                'pickup' => $pickup,
            ]);
        }

        return redirect()->route('digital-pickups.index')->with('success', 'Data penjemputan berhasil diperbarui.');
    }

    /**
     * Reset Status ke Menunggu / Batalkan Selesai (Mengatasi Salah Pencet)
     */
    public function resetStatus(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);
        $targetStatus = $request->input('target_status', 'pending');

        $pickup->update([
            'status' => $targetStatus,
            'completed_at' => $targetStatus === 'completed' ? now() : null,
            'confirmed_by' => $targetStatus === 'completed' ? (auth()->user()->name ?? 'Petugas') : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Status penjemputan siswa {$pickup->student_name} berhasil diubah ke {$pickup->status_label}.",
            'status' => $pickup->status,
            'status_label' => $pickup->status_label,
        ]);
    }

    /**
     * Batalkan Permohonan Penjemputan
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);
        $cancelerName = auth()->user()->name ?? 'Petugas Piket';

        $pickup->update([
            'status' => 'cancelled',
            'notes' => ($pickup->notes ? $pickup->notes . ' | ' : '') . 'Dibatalkan oleh ' . $cancelerName . ' pada ' . now()->format('H:i') . ' WIB',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Permohonan penjemputan siswa {$pickup->student_name} telah dibatalkan.",
            'status' => $pickup->status,
            'status_label' => $pickup->status_label,
        ]);
    }

    /**
     * Simpan pengaturan default speaker unit
     */
    public function toggleSpeaker(Request $request): JsonResponse
    {
        $enabled = $request->boolean('enabled');
        Setting::set('pickup_speaker_enabled', $enabled ? '1' : '0');

        return response()->json([
            'success' => true,
            'speaker_enabled' => $enabled,
            'message' => $enabled ? 'Fitur pemanggilan speaker diaktifkan.' : 'Fitur pemanggilan speaker dinonaktifkan (Mode Hening).',
        ]);
    }
}
