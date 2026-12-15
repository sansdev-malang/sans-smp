<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\WorkingShift;
use App\Models\WorkingShiftDetail;
use App\Models\EmployeeWorkingShift;
use App\Models\Holiday;
use App\Models\HolidayAdjustment;
use App\Models\BonusSchema;
use App\Models\BonusTier;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class HrdApiController extends Controller
{
    /**
     * Get all employees for the active school unit.
     */
    public function employees()
    {
        $schoolUnit = config('app.school_unit');
        
        $query = Employee::with(['employeeType', 'diplomas', 'employeeDocuments', 'user']);
        
        if ($schoolUnit) {
            $query->where('unit', $schoolUnit);
        }
        
        $employees = $query->get()->map(function ($emp) {
            $data = $emp->toArray();
            $data['user_role'] = $emp->user?->role;
            $data['diplomas'] = $emp->diplomas->map(function ($d) {
                return [
                    'id' => $d->id,
                    'level' => $d->level,
                    'level_label' => $d->level_label,
                    'institution_name' => $d->institution_name,
                    'graduation_year' => $d->graduation_year,
                    'diploma_number' => $d->diploma_number,
                    'original_filename' => $d->original_filename,
                    'file_size' => $d->file_size,
                    'uploaded_at' => $d->uploaded_at?->toIso8601String(),
                ];
            })->values()->all();
            $data['employee_documents'] = $emp->employeeDocuments->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'sync_uuid' => $doc->sync_uuid,
                    'category' => $doc->category,
                    'title' => $doc->title,
                    'document_number' => $doc->document_number,
                    'document_date' => $doc->document_date?->format('Y-m-d'),
                    'notes' => $doc->notes,
                    'original_filename' => $doc->original_filename,
                    'mime_type' => $doc->mime_type,
                    'file_size' => $doc->file_size,
                    'uploaded_by' => $doc->uploaded_by,
                    'uploaded_at' => $doc->uploaded_at?->toIso8601String(),
                ];
            })->values()->all();
            return $data;
        });
        
        return response()->json([
            'success' => true,
            'unit' => $schoolUnit ?? 'all',
            'data' => $employees
        ]);
    }

    /**
     * Stream / download an employee PDF diploma by diploma ID for central HRD.
     */
    public function downloadDiploma($id)
    {
        $diploma = \App\Models\EmployeeDiploma::with('employee')->find($id);
        if (! $diploma || ! $diploma->file_path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($diploma->file_path)) {
            return response()->json(['success' => false, 'message' => 'Berkas ijazah tidak ditemukan.'], 404);
        }

        $empName = \Illuminate\Support\Str::slug($diploma->employee?->raw_name ?: ($diploma->employee?->name ?? 'pegawai'), '_');
        $filename = 'Ijazah_' . strtoupper($diploma->level) . "_{$empName}.pdf";

        return response()->download(
            \Illuminate\Support\Facades\Storage::disk('public')->path($diploma->file_path),
            $filename,
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Stream / download an employee document (SK / Lainnya) by ID for central HRD.
     */
    public function downloadEmployeeDocument($id)
    {
        $doc = \App\Models\EmployeeDocument::with('employee')->find($id);
        if (! $doc || ! $doc->file_path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($doc->file_path)) {
            return response()->json(['success' => false, 'message' => 'Dokumen pegawai tidak ditemukan.'], 404);
        }

        $filename = $doc->original_filename ?: basename($doc->file_path);

        return response()->download(
            \Illuminate\Support\Facades\Storage::disk('public')->path($doc->file_path),
            $filename,
            ['Content-Type' => $doc->mime_type ?: 'application/octet-stream']
        );
    }

    /**
     * Terima unggahan/pembaruan dokumen pegawai (Ijazah, SK, Lainnya) dari HRD Pusat atau mirror unit saudara.
     */
    public function storeDocumentFromHrd(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'sync_uuid' => 'nullable|string|max:64',
            'category' => 'required|in:diploma,sk,other',
            'level' => 'nullable|string|max:20',
            'title' => 'required|string|max:255',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:20',
            'diploma_number' => 'nullable|string|max:120',
            'document_number' => 'nullable|string|max:120',
            'document_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'uploaded_by' => 'nullable|string|max:30',
            'file' => 'nullable|file|max:10240',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $optimizer = app(\App\Services\FileOptimizerService::class);
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        \App\Services\HrdDocumentSyncService::$skipCentralSync = true;
        try {
            if ($validated['category'] === 'diploma') {
                $level = strtolower((string) ($validated['level'] ?? ''));
                if (! array_key_exists($level, \App\Models\EmployeeDiploma::LEVELS)) {
                    return response()->json(['success' => false, 'message' => 'Jenjang ijazah tidak valid.'], 422);
                }

                $existing = \App\Models\EmployeeDiploma::where('employee_id', $employee->id)
                    ->where('level', $level)
                    ->first();

                $filePath = $existing?->file_path;
                $origName = $existing?->original_filename;
                $fileSize = $existing?->file_size;

                if ($request->hasFile('file')) {
                    if ($filePath && $disk->exists($filePath)) {
                        $disk->delete($filePath);
                    }
                    $opt = $optimizer->optimizeAndStoreDocument($request->file('file'), "diplomas/{$employee->id}", $level);
                    $filePath = $opt['path'];
                    $origName = $opt['original_filename'];
                    $fileSize = $opt['file_size'];
                }

                if (! $filePath) {
                    return response()->json(['success' => false, 'message' => 'File PDF ijazah wajib dilampirkan.'], 422);
                }

                $diploma = \App\Models\EmployeeDiploma::updateOrCreate(
                    ['employee_id' => $employee->id, 'level' => $level],
                    [
                        'institution_name' => ($validated['institution_name'] ?? null) ?: ($validated['title'] ?? null),
                        'graduation_year' => $validated['graduation_year'] ?? null,
                        'diploma_number' => $validated['diploma_number'] ?? ($validated['document_number'] ?? null),
                        'file_path' => $filePath,
                        'original_filename' => $origName,
                        'file_size' => $fileSize,
                        'uploaded_at' => now(),
                    ]
                );

                return response()->json(['success' => true, 'diploma_id' => $diploma->id]);
            }

            $syncUuid = ($validated['sync_uuid'] ?? null) ?: ('doc_' . \Illuminate\Support\Str::uuid());
            $existing = \App\Models\EmployeeDocument::where('employee_id', $employee->id)
                ->where('sync_uuid', $syncUuid)
                ->first();

            $filePath = $existing?->file_path;
            $origName = $existing?->original_filename;
            $mimeType = $existing?->mime_type ?? 'application/pdf';
            $fileSize = $existing?->file_size;

            if ($request->hasFile('file')) {
                if ($filePath && $disk->exists($filePath)) {
                    $disk->delete($filePath);
                }
                $opt = $optimizer->optimizeAndStoreDocument(
                    $request->file('file'),
                    "employee-documents/{$employee->id}/{$validated['category']}",
                    $validated['title']
                );
                $filePath = $opt['path'];
                $origName = $opt['original_filename'];
                $mimeType = $opt['mime_type'];
                $fileSize = $opt['file_size'];
            }

            if (! $filePath) {
                return response()->json(['success' => false, 'message' => 'File dokumen wajib dilampirkan.'], 422);
            }

            $doc = \App\Models\EmployeeDocument::updateOrCreate(
                ['sync_uuid' => $syncUuid, 'employee_id' => $employee->id],
                [
                    'category' => $validated['category'],
                    'title' => $validated['title'],
                    'document_number' => $validated['document_number'] ?? null,
                    'document_date' => $validated['document_date'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'file_path' => $filePath,
                    'original_filename' => $origName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                    'uploaded_by' => $validated['uploaded_by'] ?? 'hrd',
                    'uploaded_at' => $request->hasFile('file') ? now() : ($existing?->uploaded_at ?? now()),
                ]
            );

            return response()->json(['success' => true, 'document_id' => $doc->id, 'sync_uuid' => $doc->sync_uuid]);
        } finally {
            \App\Services\HrdDocumentSyncService::$skipCentralSync = false;
        }
    }

    /**
     * Hapus dokumen pegawai atas instruksi HRD Pusat atau sinkronisasi unit saudara.
     */
    public function deleteDocumentFromHrd(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'category' => 'required|in:diploma,sk,other',
            'sync_uuid' => 'nullable|string|max:64',
            'level' => 'nullable|string|max:20',
        ]);

        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        \App\Services\HrdDocumentSyncService::$skipCentralSync = true;
        try {
            if ($validated['category'] === 'diploma' && ! empty($validated['level'])) {
                $diploma = \App\Models\EmployeeDiploma::where('employee_id', $validated['employee_id'])
                    ->where('level', $validated['level'])
                    ->first();
                if ($diploma) {
                    if ($diploma->file_path && $disk->exists($diploma->file_path)) {
                        $disk->delete($diploma->file_path);
                    }
                    $diploma->delete();
                }
                return response()->json(['success' => true]);
            }

            if (! empty($validated['sync_uuid'])) {
                $doc = \App\Models\EmployeeDocument::where('employee_id', $validated['employee_id'])
                    ->where('sync_uuid', $validated['sync_uuid'])
                    ->first();
                if ($doc) {
                    if ($doc->file_path && $disk->exists($doc->file_path)) {
                        $disk->delete($doc->file_path);
                    }
                    $doc->delete();
                }
            }

            return response()->json(['success' => true]);
        } finally {
            \App\Services\HrdDocumentSyncService::$skipCentralSync = false;
        }
    }

    /**
     * Get all attendances for the active school unit on a specific date.
     */
    public function attendances(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $schoolUnit = config('app.school_unit');
        
        $query = Attendance::where('date', $date)->with(['employee.employeeType']);
        
        if ($schoolUnit) {
            $query->whereHas('employee', function ($q) use ($schoolUnit) {
                $q->where('unit', $schoolUnit);
            });
        }
        
        $attendances = $query->get();
        
        return response()->json([
            'success' => true,
            'unit' => $schoolUnit ?? 'all',
            'date' => $date,
            'data' => $attendances
        ]);
    }

    /**
     * Store a newly created employee in the school unit.
     */
        public function store(Request $request)
    {
        $validated = $request->validate([
            'front_title' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'no_ukg' => 'nullable|string|max:255',
            'nrg' => 'nullable|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'task_start_date' => 'nullable|date',
            'employment_status' => 'nullable|string|max:255',
            'appointment_date' => 'nullable|date',
            'last_sk_date' => 'nullable|date',
            'last_sk_number' => 'nullable|string|max:255',
            'work_period' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'zkteco_uid' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:Active,Leave,Inactive',
            'employee_type_code' => 'required|string',
            'unit' => 'required|string|max:255',
        ]);

        $type = \App\Models\EmployeeType::where('code', $validated['employee_type_code'])->first();
        if (!$type) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid employee type code.'
            ], 400);
        }

        $validated['employee_type_id'] = $type->id;
        unset($validated['employee_type_code']);

        if ($request->hasFile('photo')) {
            $manager = new ImageManager(new Driver());
            $image = $manager->decode($request->file('photo'));
            $image->scaleDown(width: 800);
            
            $filename = 'photos/' . uniqid() . '.webp';
            $fullPath = storage_path('app/public/' . $filename);
            
            if (!file_exists(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0755, true);
            }
            
            $image->save($fullPath, 80);
            $validated['photo'] = $filename;
        }

        $employee = Employee::create($validated);
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Employee created successfully.',
            'data' => $employee
        ], 201);
    }

    /**
     * Update the specified employee in the school unit.
     */
        public function update(Request $request, $id)
    {
        $employee = Employee::find($id);
        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found.'
            ], 404);
        }

        $validated = $request->validate([
            'front_title' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'no_ukg' => 'nullable|string|max:255',
            'nrg' => 'nullable|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'task_start_date' => 'nullable|date',
            'employment_status' => 'nullable|string|max:255',
            'appointment_date' => 'nullable|date',
            'last_sk_date' => 'nullable|date',
            'last_sk_number' => 'nullable|string|max:255',
            'work_period' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'zkteco_uid' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:Active,Leave,Inactive',
            'employee_type_code' => 'required|string',
            'unit' => 'required|string|max:255',
        ]);

        $type = \App\Models\EmployeeType::where('code', $validated['employee_type_code'])->first();
        if (!$type) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid employee type code.'
            ], 400);
        }

        $validated['employee_type_id'] = $type->id;
        unset($validated['employee_type_code']);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                $oldPath = str_contains($employee->photo, 'photos/') ? $employee->photo : 'photos/' . $employee->photo;
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            }
            
            $manager = new ImageManager(new Driver());
            $image = $manager->decode($request->file('photo'));
            $image->scaleDown(width: 800);
            
            $filename = 'photos/' . uniqid() . '.webp';
            $fullPath = storage_path('app/public/' . $filename);
            
            if (!file_exists(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0755, true);
            }
            
            $image->save($fullPath, 80);
            $validated['photo'] = $filename;
        }

        $employee->update($validated);
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Employee updated successfully.',
            'data' => $employee
        ], 200);
    }

    /**
     * Remove the specified employee from the school unit.
     */
    public function destroy($id)
    {
        $employee = Employee::find($id);
        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found.'
            ], 404);
        }

        $employee->delete();
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Employee deleted successfully.'
        ]);
    }

    /**
     * Get all employee types in the database.
     */
    public function employeeTypes()
    {
        $types = \App\Models\EmployeeType::all(['id', 'code', 'name']);
        return response()->json($types);
    }

    /**
     * Get all leave types in the database.
     */
    public function leaveTypes()
    {
        $types = \App\Models\LeaveType::all(['id', 'name', 'code', 'status_code', 'gets_presence_bonus', 'requires_attendance', 'requires_approval']);
        return response()->json($types);
    }

    /**
     * Sync working shifts from central HRD.
     */
    public function syncShifts(Request $request)
    {
        $shifts = $request->input('shifts', []);

        foreach ($shifts as $sData) {
            $shift = WorkingShift::updateOrCreate(
                ['code' => $sData['code']],
                [
                    'name' => $sData['name'],
                    'is_shift' => $sData['is_shift'],
                    'is_active' => $sData['is_active'] ?? true,
                    'description' => $sData['description'] ?? null
                ]
            );

            // Sync shift details (clear old ones and insert new ones)
            $shift->details()->delete();
            if (isset($sData['details']) && is_array($sData['details'])) {
                foreach ($sData['details'] as $dData) {
                    $shift->details()->create([
                        'day_of_week' => $dData['day_of_week'],
                        'start_time' => $dData['start_time'] ?? null,
                        'end_time' => $dData['end_time'] ?? null,
                        'is_off' => $dData['is_off'] ?? false,
                    ]);
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Shifts synced successfully.']);
    }

    /**
     * Sync employee shift schedules from central HRD.
     */
    public function syncSchedules(Request $request)
    {
        $schedules = $request->input('schedules', []);

        foreach ($schedules as $sData) {
            $employee = Employee::where('id', $sData['employee_id'])
                ->orWhere('nuptk_nip_nik', $sData['nuptk_nip_nik'] ?? null)
                ->first();

            if (!$employee) {
                continue;
            }

            $shift = WorkingShift::where('code', $sData['working_shift_code'])->first();
            if (!$shift) {
                continue;
            }

            EmployeeWorkingShift::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'working_shift_id' => $shift->id,
                    'start_date' => $sData['start_date'],
                ],
                [
                    'end_date' => $sData['end_date'] ?? null
                ]
            );
        }

        return response()->json(['success' => true, 'message' => 'Schedules synced successfully.']);
    }

    /**
     * Sync holidays and adjustments from central HRD.
     */
    public function syncHolidays(Request $request)
    {
        $holidays = $request->input('holidays', []);

        foreach ($holidays as $hData) {
            $holiday = Holiday::updateOrCreate(
                ['original_date' => $hData['original_date']],
                [
                    'name' => $hData['name'],
                    'is_global' => $hData['is_global'] ?? true
                ]
            );

            // Sync adjustments (clear old and insert new)
            $holiday->adjustments()->delete();
            if (isset($hData['adjustments']) && is_array($hData['adjustments'])) {
                foreach ($hData['adjustments'] as $aData) {
                    $holiday->adjustments()->create([
                        'original_date' => $aData['original_date'],
                        'adjusted_date' => $aData['adjusted_date'],
                        'school_unit_id' => $aData['school_unit_id'] ?? null,
                        'reason' => $aData['reason'] ?? null,
                    ]);
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Holidays synced successfully.']);
    }

    /**
     * Sync bonus schemas and tiers from central HRD.
     */
    public function syncBonusSchemas(Request $request)
    {
        $schemas = $request->input('schemas', []);

        foreach ($schemas as $sData) {
            $schema = BonusSchema::updateOrCreate(
                ['name' => $sData['name']],
                [
                    'is_active' => $sData['is_active'] ?? true,
                    'calculation_mode' => $sData['calculation_mode'] ?? 'early_arrival',
                ]
            );

            // Sync tiers (clear old and insert new)
            $schema->tiers()->delete();
            if (isset($sData['tiers']) && is_array($sData['tiers'])) {
                foreach ($sData['tiers'] as $tData) {
                    $schema->tiers()->create([
                        'tier_level' => $tData['tier_level'],
                        'nominal' => $tData['nominal'],
                        'min_early_minutes' => $tData['min_early_minutes'] ?? 0,
                        'max_late_minutes' => $tData['max_late_minutes'] ?? 0,
                        'max_absent_days' => $tData['max_absent_days'] ?? 0,
                    ]);
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Bonus schemas synced successfully.']);
    }

    /**
     * Get all leave requests for HRD Central.
     */
    public function leaveRequests()
    {
        $requests = LeaveRequest::with(['employee', 'leaveType', 'processedBy'])->get()->map(function ($req) {
            return [
                'id' => $req->id,
                'employee_id' => $req->employee_id,
                'employee_name' => $req->employee ? $req->employee->name : null,
                'nuptk_nip_nik' => $req->employee ? $req->employee->nuptk_nip_nik : null,
                'type' => $req->leaveType ? $req->leaveType->name : $req->type,
                'status_code' => $req->leaveType ? $req->leaveType->status_code : ($req->type === 'Sakit' ? 'S' : ($req->type === 'Cuti' ? 'C' : ($req->type === 'Dinas' ? 'H' : 'I'))),
                'gets_presence_bonus' => $req->leaveType ? $req->leaveType->gets_presence_bonus : ($req->type === 'Dinas'),
                'requires_attendance' => $req->leaveType ? $req->leaveType->requires_attendance : true,
                'requires_approval' => $req->leaveType ? $req->leaveType->requires_approval : true,
                'start_date' => $req->start_date ? $req->start_date->format('Y-m-d') : null,
                'end_date' => $req->end_date ? $req->end_date->format('Y-m-d') : null,
                'reason' => $req->reason,
                'status' => $req->status,
                'notes' => $req->notes,
                'attachment' => $req->attachment ? asset('storage/' . $req->attachment) : null,
                'created_at' => $req->created_at ? $req->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $req->updated_at ? $req->updated_at->format('Y-m-d H:i:s') : null,
                'processed_by' => $req->processedBy ? ($req->processedBy->name . ' (' . (
                    [
                        'super_admin' => 'Super Admin',
                        'admin_paud' => 'Admin PAUD',
                        'admin_sd' => 'Admin SD',
                        'admin_smp' => 'Admin SMP',
                        'kepala_sekolah' => 'Kepala Sekolah',
                        'waka' => 'Wakil Kepala Sekolah',
                    ][$req->processedBy->role] ?? $req->processedBy->role
                ) . ')') : $req->processed_by_name,
            ];
        });

        return response()->json($requests);
    }

    /**
     * Receive approval decision from HRD Central.
     */
    public function leaveDecision(Request $request)
    {
        $request->validate([
            'leave_id' => 'required|integer',
            'status' => 'required|string|in:Pending,Approved,Rejected',
            'notes' => 'nullable|string',
            'type' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'processed_by' => 'nullable|string',
            'action' => 'nullable|string',
        ]);

        $leave = LeaveRequest::with('leaveType')->find($request->input('leave_id'));
        if (!$leave) {
            return response()->json(['success' => false, 'message' => 'Leave request not found.'], 404);
        }

        $oldStatus = $leave->status;
        $oldStartDate = $leave->start_date ? Carbon::parse($leave->start_date) : null;
        $oldEndDate = $leave->end_date ? Carbon::parse($leave->end_date) : null;
        $oldRequiresAttendance = $leave->leaveType ? $leave->leaveType->requires_attendance : false;

        LeaveRequest::$skipCentralSync = true;
        try {
            // If action is delete, reset attendance if needed and remove the record
            if ($request->input('action') === 'delete') {
                if ($oldStatus === 'Approved' && !$oldRequiresAttendance && $oldStartDate && $oldEndDate) {
                    for ($date = $oldStartDate->copy(); $date->lte($oldEndDate); $date->addDay()) {
                        $attendance = Attendance::where('employee_id', $leave->employee_id)
                            ->where('date', $date->format('Y-m-d'))
                            ->first();

                        if ($attendance) {
                            if (is_null($attendance->clock_in) && is_null($attendance->clock_out)) {
                                $attendance->delete();
                            } else {
                                $attendance->update([
                                    'status' => 'Present',
                                    'calculated_bonus' => 0.00,
                                ]);
                            }
                        }
                    }
                }

                $leave->delete();
                return response()->json(['success' => true, 'message' => 'Leave request deleted successfully.']);
            }

            // Clean up previous attendance records if was previously approved
            if ($oldStatus === 'Approved' && !$oldRequiresAttendance && $oldStartDate && $oldEndDate) {
                for ($date = $oldStartDate->copy(); $date->lte($oldEndDate); $date->addDay()) {
                    $attendance = Attendance::where('employee_id', $leave->employee_id)
                        ->where('date', $date->format('Y-m-d'))
                        ->first();

                    if ($attendance) {
                        if (is_null($attendance->clock_in) && is_null($attendance->clock_out)) {
                            $attendance->delete();
                        } else {
                            $attendance->update([
                                'status' => 'Present',
                                'calculated_bonus' => 0.00,
                            ]);
                        }
                    }
                }
            }

            $leave->status = $request->input('status');
            $leave->notes = $request->input('notes');
            $leave->processed_by_id = null;
            $leave->processed_by_name = $request->input('processed_by');

            if ($request->filled('start_date')) {
                $leave->start_date = $request->input('start_date');
            }
            if ($request->filled('end_date')) {
                $leave->end_date = $request->input('end_date');
            }

            if ($request->filled('type')) {
                $newType = $request->input('type');
                $leave->type = $newType;
                
                // Sync leave_type_id
                $matchedLeaveType = \App\Models\LeaveType::where('name', $newType)->first();
                if ($matchedLeaveType) {
                    $leave->leave_type_id = $matchedLeaveType->id;
                } else {
                    $codeMap = ['Sakit' => 'S', 'Izin' => 'I', 'Cuti' => 'C', 'Dinas' => 'H'];
                    if (isset($codeMap[$newType])) {
                        $matchedByCode = \App\Models\LeaveType::where('status_code', $codeMap[$newType])->first();
                        if ($matchedByCode) {
                            $leave->leave_type_id = $matchedByCode->id;
                        }
                    }
                }
            }

            $leave->save();
            $leave->load('leaveType');
            $requiresAttendance = $leave->leaveType ? $leave->leaveType->requires_attendance : false;

            try {
                $employee = $leave->employee;
                if ($employee && $employee->user) {
                    $employee->user->notify(new \App\Notifications\LeaveDecisionNotification($leave));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to notify employee for leave decision in unit: " . $e->getMessage());
            }

            // If approved, update attendance table automatically for those days
            if ($leave->status === 'Approved' && !$requiresAttendance) {
                $startDate = Carbon::parse($leave->start_date);
                $endDate = Carbon::parse($leave->end_date);
                
                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $attendance = Attendance::where('employee_id', $leave->employee_id)
                        ->where('date', $date->format('Y-m-d'))
                        ->first();

                    $status = 'Leave';
                    if ($leave->leaveType) {
                        if ($leave->leaveType->status_code === 'S') {
                            $status = 'Sick';
                        }
                    } else {
                        if ($leave->type === 'Sakit') {
                            $status = 'Sick';
                        }
                    }

                    $getsBonus = $leave->leaveType ? $leave->leaveType->gets_presence_bonus : ($leave->type === 'Dinas');
                    $calculatedBonus = 0.00;
                    if ($getsBonus) {
                        $activeSchema = \App\Models\BonusSchema::where('is_active', true)->first();
                        if ($activeSchema) {
                            $maxTier = \App\Models\BonusTier::where('bonus_schema_id', $activeSchema->id)
                                ->orderBy('nominal', 'desc')
                                ->first();
                            if ($maxTier) {
                                $calculatedBonus = $maxTier->nominal;
                            }
                        }
                    }

                    if ($attendance) {
                        if (!$attendance->clock_in) {
                            $attendance->update([
                                'status' => $status,
                                'calculated_bonus' => $calculatedBonus,
                            ]);
                        }
                    } else {
                        Attendance::create([
                            'employee_id' => $leave->employee_id,
                            'date' => $date->format('Y-m-d'),
                            'clock_in' => null,
                            'clock_out' => null,
                            'status' => $status,
                            'calculated_bonus' => $calculatedBonus,
                        ]);
                    }
                }
            }
        } finally {
            LeaveRequest::$skipCentralSync = false;
        }

        return response()->json(['success' => true, 'message' => 'Decision processed successfully.']);
    }

    /**
     * Terima pengajuan izin/cuti yang diajukan dari Portal Pimpinan sans-hrd.
     */
    public function storeLeaveFromHrd(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'type' => 'required|string|max:100',
            'status_code' => 'nullable|string|max:10',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string',
            'status' => 'required|in:Pending,Approved,Rejected',
            'notes' => 'nullable|string',
            'attachment_url' => 'nullable|string|max:500',
        ]);

        $leaveType = \App\Models\LeaveType::where('name', $validated['type'])->first();
        if (! $leaveType && ! empty($validated['status_code'])) {
            $leaveType = \App\Models\LeaveType::where('status_code', $validated['status_code'])->first();
        }

        LeaveRequest::$skipCentralSync = true;
        try {
            $leave = LeaveRequest::create([
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $leaveType?->id,
                'type' => $validated['type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => !empty($validated['reason']) ? $validated['reason'] : '-',
                'attachment' => $validated['attachment_url'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'processed_by_name' => $validated['status'] === 'Approved' ? 'Sistem HRD Pusat' : null,
            ]);

            $requiresAttendance = $leaveType ? $leaveType->requires_attendance : false;
            if ($leave->status === 'Approved' && ! $requiresAttendance) {
                $startDate = Carbon::parse($leave->start_date);
                $endDate = Carbon::parse($leave->end_date);
                $status = (($leaveType?->status_code ?? $validated['status_code'] ?? '') === 'S' || $leave->type === 'Sakit') ? 'Sick' : 'Leave';

                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $attendance = Attendance::where('employee_id', $leave->employee_id)
                        ->where('date', $date->format('Y-m-d'))
                        ->first();

                    if (! $attendance) {
                        Attendance::create([
                            'employee_id' => $leave->employee_id,
                            'date' => $date->format('Y-m-d'),
                            'clock_in' => null,
                            'clock_out' => null,
                            'status' => $status,
                            'calculated_bonus' => 0.00,
                        ]);
                    } elseif (! $attendance->clock_in) {
                        $attendance->update(['status' => $status]);
                    }
                }
            }
        } finally {
            LeaveRequest::$skipCentralSync = false;
        }

        return response()->json([
            'success' => true,
            'leave_id' => $leave->id,
        ]);
    }

    /**
     * Sync announcements from central HRD.
     */
    public function syncAnnouncements(Request $request)
    {
        $action = $request->input('action', 'sync');
        $centralId = $request->input('central_id');

        if (!$centralId) {
            return response()->json(['success' => false, 'message' => 'Missing central_id.'], 400);
        }

        if ($action === 'delete') {
            $announcements = \App\Models\Announcement::where('central_id', $centralId)->get();
            foreach ($announcements as $ann) {
                $ann->delete();
            }
            return response()->json(['success' => true, 'message' => 'Announcement deleted successfully.']);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|string',
            'target_audience' => 'required|string',
            'publish_date' => 'nullable|date_format:Y-m-d H:i:s',
            'expiry_date' => 'nullable|date_format:Y-m-d H:i:s',
            'is_active' => 'required|boolean',
            'attachment' => 'nullable|string',
        ]);

        // Find a default creator to satisfy foreign key (a superadmin or admin)
        $admin = \App\Models\User::whereIn('role', ['super_admin', 'admin_sd', 'admin_paud', 'admin_smp', 'kepala_sekolah', 'waka'])->first()
            ?? \App\Models\User::first();
        
        $creatorId = $admin ? $admin->id : 1;

        $announcement = \App\Models\Announcement::updateOrCreate(
            ['central_id' => $centralId],
            [
                'title' => $validated['title'],
                'content' => $validated['content'],
                'category' => $validated['category'],
                'target_audience' => $validated['target_audience'],
                'publish_date' => $validated['publish_date'] ?? now(),
                'expiry_date' => $validated['expiry_date'],
                'is_active' => $validated['is_active'],
                'attachment' => $validated['attachment'],
                'created_by' => $creatorId,
            ]
        );

        // If it's active, send notification locally
        if ($announcement->is_active) {
            $audiences = explode(',', $announcement->target_audience);
            $query = \App\Models\User::where('id', '!=', $creatorId);
            
            if (!in_array('global', $audiences)) {
                $query->where(function($q) use ($audiences) {
                    $q->whereHas('employee.employeeType', function($sq) use ($audiences) {
                        $sq->whereIn('code', $audiences);
                    })->orWhereIn('role', ['super_admin', 'admin_sd', 'admin_paud', 'admin_smp', 'kepala_sekolah', 'waka']);
                });
            }
            
            $users = $query->get();
            \Illuminate\Support\Facades\Notification::send($users, new \App\Notifications\NewAnnouncementNotification($announcement));
        }

        return response()->json(['success' => true, 'message' => 'Announcement synced successfully.']);
    }

    /**
     * Sync payslip notification from central HRD.
     */
    public function syncPayslip(Request $request)
    {
        $employeeId = $request->input('employee_id');
        $period = $request->input('period');
        $fileUrl = $request->input('file_url');

        if (!$employeeId || !$period || !$fileUrl) {
            return response()->json(['success' => false, 'message' => 'Missing required fields.'], 400);
        }

        // Find the user associated with this employee_id
        $user = \App\Models\User::where('employee_id', $employeeId)->first();

        if ($user) {
            $user->notify(new \App\Notifications\NewPayslipNotification($period, $fileUrl));
        }

        return response()->json(['success' => true, 'message' => 'Payslip notification sent successfully.']);
    }

    /**
     * Verify employee credentials for SSO.
     */
    public function verify(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (\Illuminate\Support\Facades\Auth::guard('web')->attempt($credentials)) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
            if ($user && $user->employee_id) {
                $emp = Employee::find($user->employee_id);
                if ($emp && strtolower(trim((string) $emp->status)) === 'inactive') {
                    \Illuminate\Support\Facades\Auth::guard('web')->logout();
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun pegawai di unit ini sudah nonaktif.',
                    ], 403);
                }
            }
            return response()->json([
                'success' => true,
                'role' => $user->role ?? 'teacher',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Password salah.'
        ], 401);
    }

    /**
     * Sync leave type from Central HRD.
     */
    public function syncLeaveType(Request $request)
    {
        $action = $request->input('action', 'save'); // 'save' or 'delete'
        $code = $request->input('code');
        $name = $request->input('name');

        if (!$code && !$name) {
            return response()->json(['success' => false, 'message' => 'Missing code or name.'], 400);
        }

        if ($action === 'delete') {
            $leaveType = \App\Models\LeaveType::where('code', $code)->orWhere('name', $name)->first();
            if ($leaveType) {
                // Check if any leave requests use this type
                $inUse = \App\Models\LeaveRequest::where('leave_type_id', $leaveType->id)->exists();
                if ($inUse) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tipe izin tidak dapat dihapus di unit karena sedang digunakan oleh riwayat izin pegawai.'
                    ], 422);
                }
                $leaveType->delete();
            }
            return response()->json(['success' => true, 'message' => 'Leave type deleted successfully.']);
        }

        // Action: Save (Create or Update)
        $leaveType = \App\Models\LeaveType::where('code', $code)->orWhere('name', $name)->first();
        if (!$leaveType) {
            $leaveType = new \App\Models\LeaveType();
            $leaveType->code = $code ?: \Illuminate\Support\Str::slug($name);
        }

        $leaveType->name = $name;
        if ($code) {
            $leaveType->code = $code;
        }
        $leaveType->status_code = $request->input('status_code', 'I');
        $leaveType->requires_attendance = (bool) $request->input('requires_attendance', true);
        $leaveType->requires_approval = (bool) $request->input('requires_approval', true);
        $leaveType->gets_presence_bonus = (bool) $request->input('gets_presence_bonus', false);
        $leaveType->save();

        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Leave type synced successfully.',
            'data' => $leaveType
        ]);
    }

    /**
     * Get all picket schedules, areas, and swaps for HRD attendance, bonus calculation, and picket management.
     */
    public function picketAssignments(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $academicYears = \App\Models\AcademicYear::orderByDesc('start_date')
            ->get(['id', 'name', 'start_date', 'end_date', 'is_active'])
            ->unique('name')
            ->values();
        $activeAcademicYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        $selectedAcademicYearId = $request->input('academic_year_id');
        $selectedAcademicYear = $selectedAcademicYearId
            ? (\App\Models\AcademicYear::find($selectedAcademicYearId) ?? $activeAcademicYear)
            : null;

        // Fetch regular weekly picket schedules with active areas
        $schedulesQuery = \App\Models\PicketSchedule::with(['picketArea', 'employee'])
            ->whereHas('picketArea', function ($q) {
                $q->where('is_active', true);
            });

        if ($startDate && $endDate) {
            $schedulesQuery->where(function ($q) use ($startDate, $endDate) {
                $q->where(function ($sq) use ($endDate) {
                    $sq->whereNull('start_date')
                        ->orWhere('start_date', '<=', $endDate);
                })->where(function ($sq) use ($startDate) {
                    $sq->whereNull('end_date')
                        ->orWhere('end_date', '>=', $startDate);
                });
            });
        } elseif ($selectedAcademicYear && $selectedAcademicYear->start_date && $selectedAcademicYear->end_date) {
            $ayStart = $selectedAcademicYear->start_date->format('Y-m-d');
            $ayEnd = $selectedAcademicYear->end_date->format('Y-m-d');
            $schedulesQuery->where(function ($q) use ($ayStart, $ayEnd) {
                $q->where(function ($sq) use ($ayEnd) {
                    $sq->whereNull('start_date')
                        ->orWhere('start_date', '<=', $ayEnd);
                })->where(function ($sq) use ($ayStart) {
                    $sq->whereNull('end_date')
                        ->orWhere('end_date', '>=', $ayStart);
                });
            });
        }

        $schedules = $schedulesQuery->get()->map(function ($s) {
            $startTime = $s->picketArea->start_time ? substr($s->picketArea->start_time, 0, 5) : '06:30';
            $endTime = $s->picketArea->end_time ? substr($s->picketArea->end_time, 0, 5) : '07:00';
            return [
                'id' => $s->id,
                'employee_id' => $s->employee_id,
                'employee_name' => $s->employee->name ?? '-',
                'employee_position' => $s->employee->position ?? $s->employee->subject_position ?? null,
                'employee_photo' => $s->employee->photo ?? null,
                'day_of_week' => (int) $s->day_of_week,
                'start_date' => $s->start_date ? $s->start_date->format('Y-m-d') : null,
                'end_date' => $s->end_date ? $s->end_date->format('Y-m-d') : null,
                'picket_area_id' => $s->picket_area_id,
                'picket_area_name' => $s->picketArea->name ?? 'Area Piket',
                'picket_area_jobs' => $s->picketArea->jobs ?? null,
                'start_time' => $startTime . ':00',
                'end_time' => $endTime . ':00',
                'duty_hours' => $s->picketArea->duty_hours ?? "{$startTime} - {$endTime}",
            ];
        });

        $mapSwap = function ($sw) {
            return [
                'id' => $sw->id,
                'requester_id' => $sw->requester_id,
                'requester_name' => $sw->requester->name ?? '-',
                'requested_date' => $sw->requested_date ? $sw->requested_date->format('Y-m-d') : null,
                'target_employee_id' => $sw->target_employee_id,
                'target_employee_name' => $sw->targetEmployee->name ?? '-',
                'target_date' => $sw->target_date ? $sw->target_date->format('Y-m-d') : null,
                'status' => $sw->status,
                'notes' => $sw->notes,
                'created_at' => $sw->created_at ? $sw->created_at->toIso8601String() : null,
            ];
        };

        // Keep 'swaps' strictly for approved swaps (backward compatible with attendance & bonus calculation)
        $swapsQuery = \App\Models\PicketSwap::with(['requester', 'targetEmployee'])->where('status', 'approved');
        if ($startDate && $endDate) {
            $swapsQuery->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('requested_date', [$startDate, $endDate])
                    ->orWhereBetween('target_date', [$startDate, $endDate]);
            });
        }
        $swaps = $swapsQuery->get()->map($mapSwap);

        $allSwaps = \App\Models\PicketSwap::with(['requester', 'targetEmployee'])
            ->orderByDesc('created_at')
            ->get()
            ->map($mapSwap);

        $areas = \App\Models\PicketArea::withCount('schedules')
            ->orderBy('id')
            ->get()
            ->map(function ($area) {
                $startTime = $area->start_time ? substr($area->start_time, 0, 5) : '06:30';
                $endTime = $area->end_time ? substr($area->end_time, 0, 5) : '07:00';
                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'jobs' => $area->jobs,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duty_hours' => $area->duty_hours ?: "{$startTime} - {$endTime}",
                    'is_active' => (bool) $area->is_active,
                    'schedules_count' => (int) ($area->schedules_count ?? 0),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'schedules' => $schedules,
                'swaps' => $swaps,
                'all_swaps' => $allSwaps,
                'areas' => $areas,
                'academic_years' => $academicYears->map(fn ($y) => [
                    'id' => $y->id,
                    'name' => $y->name,
                    'start_date' => $y->start_date?->format('Y-m-d'),
                    'end_date' => $y->end_date?->format('Y-m-d'),
                    'is_active' => (bool) $y->is_active,
                ]),
                'active_academic_year_id' => $activeAcademicYear?->id,
            ]
        ]);
    }

    /**
     * Store or update a picket assignment initiated from central HRD.
     */
    public function storePicketAssignment(Request $request)
    {
        $validated = $request->validate([
            'picket_area_id' => 'required|exists:picket_areas,id',
            'day_of_week' => 'required|integer|between:1,6',
            'employee_id' => 'required|exists:employees,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $year = ! empty($validated['academic_year_id'])
            ? \App\Models\AcademicYear::find($validated['academic_year_id'])
            : \App\Models\AcademicYear::where('is_active', true)->first();

        $yearStartDate = $year?->start_date ? $year->start_date->format('Y-m-d') : '2026-07-01';
        $endDate = $year?->end_date ? $year->end_date->format('Y-m-d') : '2027-06-30';

        $employee = Employee::findOrFail($validated['employee_id']);
        $empTaskStart = $employee->task_start_date
            ? Carbon::parse($employee->task_start_date)->format('Y-m-d')
            : null;
        $startDate = ($empTaskStart && $empTaskStart > $yearStartDate)
            ? $empTaskStart
            : $yearStartDate;

        $schedule = \App\Models\PicketSchedule::updateOrCreate(
            [
                'picket_area_id' => $validated['picket_area_id'],
                'day_of_week' => $validated['day_of_week'],
                'employee_id' => $validated['employee_id'],
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            [
                'picket_area_id' => $validated['picket_area_id'],
                'day_of_week' => $validated['day_of_week'],
                'employee_id' => $validated['employee_id'],
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        );

        \Illuminate\Support\Facades\Cache::forget('user_has_picket_' . $validated['employee_id']);
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal piket berhasil disimpan.',
            'data' => $schedule->load(['employee', 'picketArea']),
        ]);
    }

    /**
     * Delete a picket assignment initiated from central HRD.
     */
    public function destroyPicketAssignment($id)
    {
        $schedule = \App\Models\PicketSchedule::findOrFail($id);
        $empId = $schedule->employee_id;
        $schedule->delete();

        \Illuminate\Support\Facades\Cache::forget('user_has_picket_' . $empId);
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Penugasan piket berhasil dihapus.',
        ]);
    }

    /**
     * Store a new picket area initiated from central HRD.
     */
    public function storePicketArea(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'jobs' => 'nullable|string',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'duty_hours' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $startTime = ! empty($validated['start_time']) ? substr($validated['start_time'], 0, 5) : '06:30';
        $endTime = ! empty($validated['end_time']) ? substr($validated['end_time'], 0, 5) : '07:00';
        $validated['start_time'] = $startTime;
        $validated['end_time'] = $endTime;
        $validated['duty_hours'] = ! empty($validated['duty_hours']) ? $validated['duty_hours'] : "{$startTime} - {$endTime}";
        $validated['is_active'] = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;

        $area = \App\Models\PicketArea::create($validated);
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Area piket baru berhasil ditambahkan.',
            'data' => $area,
        ]);
    }

    /**
     * Update a picket area initiated from central HRD.
     */
    public function updatePicketArea(Request $request, $id)
    {
        $area = \App\Models\PicketArea::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'jobs' => 'nullable|string',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'duty_hours' => 'nullable|string|max:100',
            'is_active' => 'required|boolean',
        ]);

        $startTime = ! empty($validated['start_time']) ? substr($validated['start_time'], 0, 5) : ($area->start_time ? substr($area->start_time, 0, 5) : '06:30');
        $endTime = ! empty($validated['end_time']) ? substr($validated['end_time'], 0, 5) : ($area->end_time ? substr($area->end_time, 0, 5) : '07:00');
        $validated['start_time'] = $startTime;
        $validated['end_time'] = $endTime;
        $validated['duty_hours'] = ! empty($validated['duty_hours']) ? $validated['duty_hours'] : "{$startTime} - {$endTime}";

        $area->update($validated);
        foreach ($area->schedules()->pluck('employee_id')->unique() as $empId) {
            \Illuminate\Support\Facades\Cache::forget('user_has_picket_' . $empId);
        }
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Data area piket berhasil diperbarui.',
            'data' => $area,
        ]);
    }

    /**
     * Delete a picket area initiated from central HRD.
     */
    public function destroyPicketArea($id)
    {
        $area = \App\Models\PicketArea::findOrFail($id);
        $empIds = $area->schedules()->pluck('employee_id')->unique();
        $area->delete();

        foreach ($empIds as $empId) {
            \Illuminate\Support\Facades\Cache::forget('user_has_picket_' . $empId);
        }
        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Area piket berhasil dihapus.',
        ]);
    }

    /**
     * Approve or reject a picket swap request from central HRD.
     */
    public function picketSwapDecision(Request $request, $id)
    {
        $validated = $request->validate([
            'decision' => 'required|in:approve,reject',
        ]);

        $swap = \App\Models\PicketSwap::findOrFail($id);

        if ($validated['decision'] === 'approve') {
            if ($swap->status !== 'approved_by_target') {
                return response()->json([
                    'success' => false,
                    'message' => 'Permohonan tukar piket harus disetujui terlebih dahulu oleh guru pengganti.',
                ], 422);
            }

            $swap->update([
                'status' => 'approved',
                'approved_by_id' => null,
            ]);
            $type = 'approved';
            $message = 'Permohonan tukar jadwal piket berhasil disetujui.';
        } else {
            if (! in_array($swap->status, ['pending', 'approved_by_target'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya permohonan berstatus menunggu yang dapat ditolak.',
                ], 422);
            }

            $swap->update(['status' => 'rejected']);
            $type = 'rejected';
            $message = 'Permohonan tukar jadwal piket berhasil ditolak.';
        }

        $this->invalidateDashboardCache();

        try {
            $users = \App\Models\User::whereIn('employee_id', [$swap->requester_id, $swap->target_employee_id])->get();
            \Illuminate\Support\Facades\Notification::send($users, new \App\Notifications\PicketSwapNotification($swap, $type));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed sending HRD picket swap notification: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $swap,
        ]);
    }

    /**
     * Get full mutation snapshot (biodata, photo, diplomas, user credentials hash) for cross-unit transfer.
     */
    public function mutationSnapshot($id)
    {
        $employee = Employee::with(['employeeType', 'diplomas', 'user'])->find($id);
        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Pegawai tidak ditemukan di unit asal.',
            ], 404);
        }

        if (strtolower(trim((string) $employee->status)) === 'inactive') {
            return response()->json([
                'success' => false,
                'message' => 'Pegawai yang sudah berstatus Nonaktif tidak dapat dimutasi.',
            ], 422);
        }

        $rawAttrs = $employee->getAttributes();
        $rawAttrs['employee_type_code'] = $employee->employeeType?->code;

        $photoPayload = null;
        if (!empty($employee->photo)) {
            $photoPath = str_contains($employee->photo, 'photos/') ? $employee->photo : 'photos/' . ltrim($employee->photo, '/');
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($photoPath)) {
                $photoPayload = [
                    'filename' => basename($photoPath),
                    'content_base64' => base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($photoPath)),
                ];
            }
        }

        $diplomasPayload = $employee->diplomas->map(function ($d) {
            $content = null;
            if (!empty($d->file_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($d->file_path)) {
                $content = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($d->file_path));
            }
            return [
                'level' => $d->level,
                'institution_name' => $d->institution_name,
                'graduation_year' => $d->graduation_year,
                'diploma_number' => $d->diploma_number,
                'original_filename' => $d->original_filename,
                'file_size' => $d->file_size,
                'uploaded_at' => $d->uploaded_at?->toDateTimeString(),
                'content_base64' => $content,
            ];
        })->values()->all();

        $userPayload = null;
        if ($employee->user) {
            $userPayload = [
                'name' => $employee->user->name,
                'email' => $employee->user->email,
                'password_hash' => $employee->user->getAttributes()['password'] ?? null,
                'role' => $employee->user->role,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => $rawAttrs,
                'photo' => $photoPayload,
                'diplomas' => $diplomasPayload,
                'user' => $userPayload,
            ],
        ]);
    }

    /**
     * Receive a mutated employee into this unit database (clone biodata, photo, diplomas, and account).
     */
    public function mutateIn(Request $request)
    {
        $request->validate([
            'employee' => 'required|array',
            'employee.name' => 'required|string|max:255',
            'employee.gender' => 'required|in:Male,Female,L,P',
            'employee.email' => 'nullable|email|max:255',
            'employee.employee_type_code' => 'required|string',
            'photo' => 'nullable|array',
            'photo.filename' => 'nullable|string',
            'photo.content_base64' => 'nullable|string',
            'diplomas' => 'nullable|array',
            'user' => 'nullable|array',
        ]);

        $empInput = $request->input('employee', []);
        $photoData = $request->input('photo');
        $diplomas = $request->input('diplomas', []);
        $userPayload = $request->input('user');
        $type = \App\Models\EmployeeType::where('code', $empInput['employee_type_code'])->first();
        if (!$type) {
            return response()->json([
                'success' => false,
                'message' => "Tipe pegawai '{$empInput['employee_type_code']}' tidak ditemukan di unit tujuan.",
            ], 422);
        }

        $zktecoUid = !empty($empInput['zkteco_uid']) ? trim((string) $empInput['zkteco_uid']) : null;
        $email = !empty($empInput['email']) ? strtolower(trim((string) $empInput['email'])) : null;

        if ($zktecoUid) {
            $activeUidConflict = Employee::where('zkteco_uid', $zktecoUid)
                ->where('status', '!=', 'Inactive')
                ->first();
            if ($activeUidConflict) {
                return response()->json([
                    'success' => false,
                    'message' => "UID ZKTeco {$zktecoUid} masih aktif digunakan oleh {$activeUidConflict->name} di unit tujuan.",
                ], 422);
            }
        }

        if ($email) {
            $activeEmailConflict = Employee::whereRaw('LOWER(email) = ?', [$email])
                ->where('status', '!=', 'Inactive')
                ->first();
            if ($activeEmailConflict) {
                return response()->json([
                    'success' => false,
                    'message' => "Email {$email} masih aktif digunakan oleh {$activeEmailConflict->name} di unit tujuan.",
                ], 422);
            }
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($empInput, $photoData, $diplomas, $userPayload, $type, $zktecoUid, $email) {
            if ($zktecoUid) {
                Employee::where('zkteco_uid', $zktecoUid)
                    ->where('status', 'Inactive')
                    ->update(['zkteco_uid' => null]);
            }

            $fillableMap = array_flip((new Employee())->getFillable());
            $empAttrs = array_intersect_key($empInput, $fillableMap);
            unset($empAttrs['photo']);

            $empAttrs['employee_type_id'] = $type->id;
            $empAttrs['unit'] = config('app.school_unit', $empInput['unit'] ?? 'smp');
            $empAttrs['status'] = 'Active';
            $empAttrs['email'] = $email;
            $empAttrs['zkteco_uid'] = $zktecoUid;

            if (!empty($photoData['content_base64'])) {
                $decoded = base64_decode($photoData['content_base64'], true);
                if ($decoded !== false) {
                    $ext = pathinfo((string) ($photoData['filename'] ?? ''), PATHINFO_EXTENSION) ?: 'webp';
                    $ext = preg_replace('/[^a-zA-Z0-9]/', '', $ext) ?: 'webp';
                    $photoRelPath = 'photos/' . uniqid('mut_') . '.' . strtolower($ext);
                    \Illuminate\Support\Facades\Storage::disk('public')->put($photoRelPath, $decoded);
                    $empAttrs['photo'] = $photoRelPath;
                }
            }

            $newEmployee = Employee::create($empAttrs);

            foreach ($diplomas as $dip) {
                if (empty($dip['level']) || empty($dip['content_base64'])) {
                    continue;
                }
                $pdfBytes = base64_decode($dip['content_base64'], true);
                if ($pdfBytes === false) {
                    continue;
                }
                $dipRelPath = "diplomas/{$newEmployee->id}/{$dip['level']}_" . uniqid() . '.pdf';
                \Illuminate\Support\Facades\Storage::disk('public')->put($dipRelPath, $pdfBytes);

                \App\Models\EmployeeDiploma::updateOrCreate(
                    ['employee_id' => $newEmployee->id, 'level' => $dip['level']],
                    [
                        'institution_name' => $dip['institution_name'] ?? null,
                        'graduation_year' => $dip['graduation_year'] ?? null,
                        'diploma_number' => $dip['diploma_number'] ?? null,
                        'file_path' => $dipRelPath,
                        'original_filename' => $dip['original_filename'] ?? ($dip['level'] . '.pdf'),
                        'file_size' => $dip['file_size'] ?? strlen($pdfBytes),
                        'uploaded_at' => $dip['uploaded_at'] ?? now(),
                    ]
                );
            }

            $accountEmail = !empty($userPayload['email']) ? strtolower(trim((string) $userPayload['email'])) : $email;
            $accountCreated = false;

            if ($accountEmail) {
                $incomingRole = strtolower((string) ($userPayload['role'] ?? 'employee'));
                $targetRole = in_array($incomingRole, ['kepala_sekolah', 'waka', 'pimpinan', 'manajemen', 'guru', 'wali_kelas', 'employee'], true)
                    ? $incomingRole
                    : 'employee';

                $unitUser = \App\Models\User::whereRaw('LOWER(email) = ?', [$accountEmail])->first();
                $passwordHash = $userPayload['password_hash'] ?? null;

                if ($unitUser) {
                    $updateData = [
                        'name' => $newEmployee->raw_name,
                        'employee_id' => $newEmployee->id,
                    ];
                    if (!in_array($unitUser->role, ['super_admin', 'admin_paud', 'admin_sd', 'admin_smp'], true)) {
                        $updateData['role'] = $targetRole;
                    }
                    $unitUser->update($updateData);
                } else {
                    $unitUser = \App\Models\User::create([
                        'name' => $newEmployee->raw_name,
                        'email' => $accountEmail,
                        'password' => bcrypt('sans1234'),
                        'role' => $targetRole,
                        'employee_id' => $newEmployee->id,
                    ]);
                }

                if ($passwordHash) {
                    \Illuminate\Support\Facades\DB::table('users')
                        ->where('id', $unitUser->id)
                        ->update(['password' => $passwordHash]);
                }

                $accountCreated = true;
            }

            return [
                'employee' => $newEmployee->load('employeeType'),
                'account_created' => $accountCreated,
            ];
        });

        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Data pegawai hasil mutasi berhasil dibuat di unit tujuan.',
            'data' => $result['employee'],
            'account_created' => $result['account_created'],
        ], 201);
    }

    /**
     * Deactivate an employee in the origin unit upon mutation without cascading deletes of history.
     */
    public function mutateOut(Request $request, $id)
    {
        $employee = Employee::find($id);
        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Pegawai asal tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'to_unit_name' => 'required|string|max:100',
            'mutation_date' => 'required|date',
            'sk_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($employee, $validated) {
            $tmtFormatted = Carbon::parse($validated['mutation_date'])->format('d-m-Y');
            $mutationLine = "[Mutasi] Dipindahkan ke Unit {$validated['to_unit_name']} per {$tmtFormatted}";
            if (!empty($validated['sk_number'])) {
                $mutationLine .= " (SK: {$validated['sk_number']})";
            }
            if (!empty($validated['notes'])) {
                $mutationLine .= " - {$validated['notes']}";
            }

            $existingNotes = trim((string) ($employee->notes ?? ''));
            $combinedNotes = $existingNotes !== '' ? ($mutationLine . "\n" . $existingNotes) : $mutationLine;

            $employee->update([
                'status' => 'Inactive',
                'notes' => $combinedNotes,
            ]);

            $prevDay = Carbon::parse($validated['mutation_date'])->subDay()->toDateString();
            \App\Models\PicketSchedule::where('employee_id', $employee->id)
                ->where(function ($q) use ($validated) {
                    $q->whereNull('end_date')
                      ->orWhere('end_date', '>=', $validated['mutation_date']);
                })
                ->update(['end_date' => $prevDay]);

            \App\Models\HomeroomAssignment::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        });

        $this->invalidateDashboardCache();

        return response()->json([
            'success' => true,
            'message' => 'Pegawai di unit asal berhasil dinonaktifkan untuk mutasi.',
        ]);
    }

    /**
     * Sync employee evaluation / coaching note from central HRD.
     */
    public function syncEmployeeEvaluations(Request $request)
    {
        $action = $request->input('action', 'upsert');
        $hrdEvalId = (int) $request->input('hrd_evaluation_id');
        if ($hrdEvalId <= 0) {
            return response()->json(['success' => false, 'message' => 'Missing hrd_evaluation_id'], 422);
        }

        if ($action === 'delete') {
            $existing = \App\Models\EmployeeEvaluation::where('hrd_evaluation_id', $hrdEvalId)->first();
            if ($existing) {
                \Illuminate\Support\Facades\Cache::forget('emp_eval_sync_' . $existing->employee_id);
                $existing->delete();
            }
            return response()->json(['success' => true, 'message' => 'Evaluation deleted.']);
        }

        $empId = (int) $request->input('employee_id');
        $emp = Employee::find($empId);
        if (! $emp && $request->filled('employee_email')) {
            $emp = Employee::where('email', $request->input('employee_email'))->first();
            if ($emp) {
                $empId = (int) $emp->id;
            }
        }

        if (! $emp || $empId <= 0) {
            return response()->json(['success' => false, 'message' => 'Employee not found in unit.'], 404);
        }

        $attrs = [
            'employee_id' => $empId,
            'employee_email' => $request->input('employee_email') ?: $emp->email,
            'evaluation_date' => $request->input('evaluation_date') ?: now()->toDateString(),
            'case_title' => (string) $request->input('case_title', '-'),
            'evaluation_result' => (string) $request->input('evaluation_result', '-'),
            'follow_up' => (string) $request->input('follow_up', '-'),
            'status' => (string) $request->input('status', 'monitoring'),
            'creator_name' => (string) $request->input('creator_name', 'HRD'),
        ];

        $incomingAck = $request->input('acknowledged_at');
        if (! empty($incomingAck)) {
            $attrs['acknowledged_at'] = Carbon::parse($incomingAck);
            $attrs['acknowledged_by_name'] = $request->input('acknowledged_by_name');
            $attrs['synced_back_at'] = now();
        } else {
            $attrs['acknowledged_at'] = null;
            $attrs['acknowledged_by_user_id'] = null;
            $attrs['acknowledged_by_name'] = null;
            $attrs['synced_back_at'] = null;
        }

        \App\Models\EmployeeEvaluation::updateOrCreate(
            ['hrd_evaluation_id' => $hrdEvalId],
            $attrs
        );

        \Illuminate\Support\Facades\Cache::forget('emp_eval_sync_' . $empId);

        return response()->json(['success' => true, 'message' => 'Evaluation synced successfully.']);
    }

    /**
     * Invalidate dashboard performance caches on sync events.
     */
    protected function invalidateDashboardCache()
    {
        $unitId = config('app.school_unit_id');
        $currentMonth = date('Y-m');
        $nextMonth = date('Y-m', strtotime('+1 month'));

        \Illuminate\Support\Facades\Cache::forget('dashboard_master_counts_' . $unitId);
        \Illuminate\Support\Facades\Cache::forget('hrd_matrix_unit_' . $unitId . '_' . date('Y-m-d'));
        \Illuminate\Support\Facades\Cache::forget('dashboard_activity_logs_' . $unitId);
        \Illuminate\Support\Facades\Cache::forget('hrd_bonus_report_' . $unitId . '_' . $currentMonth);
        \Illuminate\Support\Facades\Cache::forget('hrd_bonus_report_' . $unitId . '_' . $nextMonth);
    }

    /**
     * Daftar sesi pengguna aktif/online unit dari tabel sessions.
     */
    public function onlineUsers(Request $request)
    {
        $minutes = max(1, min(1440, (int) $request->query('minutes', 5)));
        $nowTs = Carbon::now('Asia/Jakarta')->timestamp;
        $cutoffTs = $nowTs - ($minutes * 60);

        $rows = \Illuminate\Support\Facades\DB::table('sessions as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('employees as e', 'e.id', '=', 'u.employee_id')
            ->whereNotNull('s.user_id')
            ->where('s.last_activity', '>=', $cutoffTs)
            ->orderByDesc('s.last_activity')
            ->select([
                's.id as session_id',
                's.user_id',
                'u.name',
                'u.email',
                'u.role',
                'u.employee_id',
                'e.id as emp_id',
                'e.status as emp_status',
                'e.notes as emp_notes',
                's.ip_address',
                's.user_agent',
                's.last_activity',
            ])
            ->get()
            ->map(function ($row) use ($nowTs) {
                $lastTs = (int) $row->last_activity;

                return [
                    'session_id' => (string) $row->session_id,
                    'user_id' => (int) $row->user_id,
                    'name' => (string) $row->name,
                    'email' => (string) $row->email,
                    'role' => (string) ($row->role ?? ''),
                    'employee_id' => $row->employee_id ? (int) $row->employee_id : null,
                    'has_employee_link' => ! empty($row->employee_id),
                    'employee_exists' => $row->employee_id ? ($row->emp_id !== null) : false,
                    'employee_status' => $row->emp_status ? (string) $row->emp_status : null,
                    'employee_notes' => $row->emp_notes ? (string) $row->emp_notes : null,
                    'ip_address' => (string) ($row->ip_address ?? '-'),
                    'user_agent' => (string) ($row->user_agent ?? ''),
                    'last_activity' => $lastTs,
                    'seconds_ago' => max(0, $nowTs - $lastTs),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => [
                'minutes' => $minutes,
                'server_time' => $nowTs,
                'total' => $rows->count(),
            ],
        ]);
    }

    /**
     * Hapus sesi tertentu atau seluruh sesi user (Force Logout dari HRD Super Admin).
     */
    public function forceLogoutSession(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'nullable|string|max:120',
            'user_id' => 'nullable|integer',
        ]);

        $sessionId = trim((string) ($validated['session_id'] ?? ''));
        $userId = isset($validated['user_id']) ? (int) $validated['user_id'] : 0;

        if ($sessionId === '' && $userId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter session_id atau user_id wajib diisi.',
            ], 422);
        }

        $query = \Illuminate\Support\Facades\DB::table('sessions');
        if ($sessionId !== '') {
            $query->where('id', $sessionId);
        } else {
            $query->where('user_id', $userId);
        }

        $deleted = $query->delete();

        return response()->json([
            'success' => true,
            'deleted_count' => $deleted,
            'message' => $deleted > 0
                ? "Berhasil mengeluarkan {$deleted} sesi aktif."
                : 'Sesi sudah berakhir atau tidak ditemukan.',
        ]);
    }
}

