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
     * Tampilan Monitoring Penjemputan Real-Time Berdasarkan Rombel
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

        // Jika wali kelas, default ke kelas binaannya
        $defaultClassroomId = null;
        if (!$isAdminUser && $user && $user->employee_id) {
            $fromAssignment = \App\Models\HomeroomAssignment::where('employee_id', $user->employee_id)
                ->where('is_active', true)
                ->value('classroom_id');
            $fromClassroom = Classroom::where('homeroom_teacher_id', $user->employee_id)->value('id');
            $defaultClassroomId = $fromAssignment ?: $fromClassroom;
        }

        $classrooms = Classroom::with('classLevel')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        if (!$defaultClassroomId && $classrooms->isNotEmpty()) {
            $defaultClassroomId = $classrooms->first()->id;
        }

        $selectedClassroomId = $request->get('classroom_id', $defaultClassroomId);
        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId) ?? $classrooms->first();
        
        // Filter Tanggal & Periode
        $period = $request->get('period', 'today');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if ($period === 'yesterday') {
            $startDate = now()->subDay()->toDateString();
            $endDate = now()->subDay()->toDateString();
        } elseif ($period === 'this_week') {
            $startDate = now()->startOfWeek()->toDateString();
            $endDate = now()->endOfWeek()->toDateString();
        } elseif ($period === 'this_month') {
            $startDate = now()->startOfMonth()->toDateString();
            $endDate = now()->endOfMonth()->toDateString();
        } elseif ($period === 'custom' && $startDate && $endDate) {
            // Rentang kustom
        } else {
            $period = 'today';
            $startDate = $request->get('date', now()->toDateString());
            $endDate = $startDate;
        }

        $selectedDate = $startDate;
        $statusFilter = $request->get('status', 'all'); // 'all', 'waiting', 'called', 'completed'
        $search = $request->get('search');

        // Query seluruh siswa aktif di rombel terpilih (status 'aktif' atau 'active')
        $students = collect();
        if ($selectedClassroom) {
            $studentQuery = Student::where('classroom_id', $selectedClassroom->id)
                ->where(function ($q) {
                    $q->whereNull('status')
                      ->orWhereIn('status', ['aktif', 'active', 'Aktif', 'Active']);
                });

            if ($search) {
                $studentQuery->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%");
                });
            }

            $students = $studentQuery->orderBy('full_name', 'asc')->get();
        }

        // Ambil data jemputan pada tanggal/periode terpilih untuk unit ini
        $pickupQuery = DigitalPickup::where('unit', $this->unit);
        if ($startDate === $endDate) {
            $pickupQuery->whereDate('pickup_date', $startDate);
        } else {
            $pickupQuery->whereBetween('pickup_date', [$startDate, $endDate]);
        }
        $pickups = $pickupQuery->get()->keyBy(function ($item) {
            return (!empty($item->nis) && $item->nis !== '-') ? 'nis_' . trim($item->nis) : 'id_' . $item->student_id;
        });

        // Gabungkan seluruh siswa di rombel dengan status penjemputan
        $studentList = $students->map(function ($st) use ($pickups) {
            $p = (!empty($st->nis) && $st->nis !== '-') ? $pickups->get('nis_' . trim($st->nis)) : null;
            if (!$p) {
                $p = $pickups->get('id_' . $st->id);
            }
            return (object) [
                'student' => $st,
                'pickup' => $p,
                'status' => $p ? $p->status : 'unrecorded',
            ];
        });

        // Hitung statistik untuk rombel terpilih
        $stats = [
            'total' => $studentList->count(),
            'waiting' => $studentList->whereIn('status', ['unrecorded', 'pending'])->count(),
            'called' => $studentList->where('status', 'called')->count(),
            'completed' => $studentList->where('status', 'completed')->count(),
        ];

        // Filter status jika dipilih
        if ($statusFilter === 'waiting') {
            $studentList = $studentList->whereIn('status', ['unrecorded', 'pending']);
        } elseif ($statusFilter === 'called') {
            $studentList = $studentList->where('status', 'called');
        } elseif ($statusFilter === 'completed') {
            $studentList = $studentList->where('status', 'completed');
        }

        // Urutan: Dipanggil di speaker paling atas, lalu menunggu/standar, lalu selesai
        $studentList = $studentList->sortBy(function ($item) {
            return match ($item->status) {
                'called' => 1,
                'pending' => 2,
                'unrecorded' => 3,
                'completed' => 4,
                'cancelled' => 5,
                default => 6,
            };
        })->values();

        $speakerSetting = Setting::get('pickup_speaker_enabled', '1') === '1';

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Live-Search')) {
            return response()->json([
                'table_html' => mobile_view('admin.digital-pickups.table', compact('studentList', 'stats', 'selectedClassroom', 'selectedDate', 'period', 'startDate', 'endDate'))->render(),
                'stats' => $stats,
            ]);
        }

        return mobile_view('admin.digital-pickups.index', compact(
            'studentList',
            'stats',
            'classrooms',
            'selectedClassroom',
            'selectedDate',
            'statusFilter',
            'search',
            'speakerSetting',
            'period',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Aksi Cepat 1-Klik: Panggil Speaker, Konfirmasi Selesai, atau Reset Status (Mengatasi Salah Pencet)
     */
    public function quickAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:call,complete,reset,cancel',
            'student_id' => 'required|exists:students,id',
            'pickup_id' => 'nullable',
            'date' => 'nullable|date',
            'target_status' => 'nullable|string|in:pending,unrecorded',
        ]);

        $action = $validated['action'];
        $studentId = $validated['student_id'];
        $selectedDate = $validated['date'] ?? now()->toDateString();
        $student = Student::with('classroom')->findOrFail($studentId);

        $pickup = null;
        if (!empty($validated['pickup_id'])) {
            $pickup = DigitalPickup::find($validated['pickup_id']);
        }

        if (!$pickup) {
            $pickup = DigitalPickup::where('unit', $this->unit)
                ->where(function ($q) use ($student) {
                    if (!empty($student->nis) && $student->nis !== '-') {
                        $q->where('nis', $student->nis);
                    } else {
                        $q->where('student_id', $student->id);
                    }
                })
                ->whereDate('pickup_date', $selectedDate)
                ->first();
        }

        $actorName = auth()->user()->name ?? 'Petugas Sekolah';

        // Jika belum ada record penjemputan hari ini, buat otomatis (tanpa form manual)
        if (!$pickup) {
            $pickup = DigitalPickup::create([
                'student_id' => $student->id,
                'unit' => $this->unit,
                'nis' => $student->nis ?? '-',
                'student_name' => $student->full_name,
                'classroom' => $student->classroom?->name ?? 'Kelas',
                'parent_name' => 'Wali Murid',
                'pickup_method' => 'self',
                'pickup_date' => $selectedDate,
                'status' => 'pending',
            ]);
        }

        if ($action === 'call') {
            $pickup->update([
                'status' => 'called',
                'called_at' => now(),
                'called_by' => $actorName,
                'call_count' => ($pickup->call_count ?? 0) + 1,
            ]);

            $speechText = $this->generateSpeechText($pickup);

            return response()->json([
                'success' => true,
                'message' => "Panggilan untuk {$pickup->student_name} disiarkan.",
                'speech_text' => $speechText,
                'pickup_id' => $pickup->id,
                'status' => 'called',
            ]);
        }

        if ($action === 'complete') {
            $pickup->update([
                'status' => 'completed',
                'completed_at' => now(),
                'confirmed_by' => $actorName,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Siswa {$pickup->student_name} selesai dijemput.",
                'pickup_id' => $pickup->id,
                'status' => 'completed',
            ]);
        }

        if ($action === 'reset') {
            // Jika record dibuat otomatis oleh petugas piket di sekolah (bukan pengajuan wali murid dari portal)
            // maka hapus permohonan tersebut agar status siswa di tabel kembali bersih ke "Belum Dijemput" (unrecorded)
            if (empty($pickup->user_id) && empty($pickup->parent_phone)) {
                $studentName = $pickup->student_name;
                $pickup->delete();

                return response()->json([
                    'success' => true,
                    'message' => "Status {$studentName} dikembalikan ke Belum Dijemput.",
                    'status' => 'unrecorded',
                ]);
            }

            // Jika diajukan resmi oleh wali murid via portal SANS Parent, kembalikan status ke 'pending'
            $pickup->update([
                'status' => 'pending',
                'called_at' => null,
                'called_by' => null,
                'call_count' => 0,
                'completed_at' => null,
                'confirmed_by' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Status penjemputan {$pickup->student_name} dikembalikan ke Belum Dijemput.",
                'pickup_id' => $pickup->id,
                'status' => 'pending',
            ]);
        }

        if ($action === 'cancel') {
            $pickup->update([
                'status' => 'cancelled',
            ]);

            return response()->json([
                'success' => true,
                'message' => "Permintaan penjemputan {$pickup->student_name} dibatalkan.",
                'pickup_id' => $pickup->id,
                'status' => 'cancelled',
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Aksi tidak valid.'], 400);
    }

    /**
     * Backward-Compatible: Call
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

        $speechText = $this->generateSpeechText($pickup);

        return response()->json([
            'success' => true,
            'message' => "Panggilan untuk {$pickup->student_name} berhasil diaktifkan.",
            'speech_text' => $speechText,
            'status' => $pickup->status,
        ]);
    }

    /**
     * Backward-Compatible: Complete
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
            'message' => "Siswa {$pickup->student_name} telah selesai dijemput.",
            'status' => $pickup->status,
        ]);
    }

    /**
     * Backward-Compatible: Reset Status
     */
    public function resetStatus(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);
        $targetStatus = $request->input('target_status', 'pending');

        $pickup->update([
            'status' => $targetStatus,
            'completed_at' => null,
            'confirmed_by' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Status penjemputan siswa {$pickup->student_name} berhasil dikembalikan.",
            'status' => $pickup->status,
        ]);
    }

    /**
     * Backward-Compatible: Cancel
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        $pickup = DigitalPickup::findOrFail($id);
        $pickup->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => "Permohonan penjemputan {$pickup->student_name} dibatalkan.",
            'status' => $pickup->status,
        ]);
    }

    /**
     * Simpan Pengaturan Speaker Unit (Aktif / Mode Hening)
     */
    public function toggleSpeaker(Request $request): JsonResponse
    {
        $enabled = $request->boolean('enabled');
        Setting::set('pickup_speaker_enabled', $enabled ? '1' : '0');

        return response()->json([
            'success' => true,
            'speaker_enabled' => $enabled,
            'message' => $enabled ? 'Fitur pemanggilan speaker diaktifkan.' : 'Mode Hening diaktifkan (tanpa suara speaker).',
        ]);
    }

    /**
     * Membersihkan nama dari gelar akademik, tanda petik/apostrof, dan singkatan agar TTS membaca lancar tanpa mengeja
     */
    protected function cleanNameForSpeech(?string $name): string
    {
        if (empty($name)) {
            return '';
        }
        // 1. Hapus gelar akademik di belakang koma (misal: ", St., Mm", ", S.Pd", ", M.Kom", dll)
        $clean = preg_replace('/,.*$/', '', $name);
        // 2. Hilangkan tanda petik/apostrof agar tidak dieja huruf per huruf (Rifa'i -> Rifai)
        $clean = str_replace(["'", '’', '`'], '', $clean);
        // 3. Hapus titik singkatan nama (misal: "M." -> "M ", "Muh." -> "Muh ")
        $clean = preg_replace('/\.(\s+|$)/', ' ', $clean);
        // 4. Normalisasi spasi
        return trim(preg_replace('/\s+/', ' ', $clean));
    }

    /**
     * Susun teks panggilan audio ramah TTS dengan lokasi resmi "area penjemputan"
     */
    protected function generateSpeechText(DigitalPickup $pickup): string
    {
        $cleanStudentName = $this->cleanNameForSpeech($pickup->student_name);
        $cleanPickerName = $this->cleanNameForSpeech($pickup->picker_name);
        $cleanClassroom = str_replace(['Rombel', 'rombel'], '', $pickup->classroom);
        $cleanClassroom = trim(preg_replace('/\s+/', ' ', $cleanClassroom));

        $penjemputInfo = '';
        if ($pickup->pickup_method === 'ojol') {
            $penjemputInfo = 'Ojek Online ' . ($cleanPickerName ?: '') . ($pickup->vehicle_plate ? ' dengan plat nomor ' . $pickup->vehicle_plate : '');
        } elseif ($cleanPickerName) {
            $penjemputInfo = 'penjemput atas nama ' . $cleanPickerName;
        } else {
            $penjemputInfo = 'penjemput';
        }

        return "Panggilan penjemputan. Kepada ananda {$cleanStudentName}, kelas {$cleanClassroom}. {$penjemputInfo} telah tiba di area penjemputan. Silakan menuju ke area penjemputan. Terima kasih.";
    }
}
