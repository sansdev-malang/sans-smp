<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SpmbCandidate;
use App\Models\Student;
use App\Models\StudentClassroomHistory;
use App\Services\SpmbIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SpmbCandidateController extends Controller
{
    protected SpmbIntegrationService $service;

    public function __construct(SpmbIntegrationService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of SPMB Candidates.
     */
    public function index(Request $request)
    {
        // 1. Get available academic years from SANS Unit master
        $unitAcademicYears = AcademicYear::orderBy('name', 'desc')->orderBy('semester', 'asc')->get();
        $activeAcademicYear = $unitAcademicYears->firstWhere('is_active', true) ?? $unitAcademicYears->first();

        // Unique yearly academic years for annual entities
        $uniqueAcademicYears = $unitAcademicYears->groupBy('name')->map(function ($group) {
            $activeInGroup = $group->firstWhere('is_active', true);
            $chosen = $activeInGroup ?: $group->first();
            $chosen->has_active = (bool) $activeInGroup;
            return $chosen;
        })->values();

        // Also gather any academic years present in spmb_candidates table
        $spmbDistinctYears = SpmbCandidate::select('academic_year')
            ->whereNotNull('academic_year')
            ->distinct()
            ->pluck('academic_year')
            ->map(function($y) { return str_replace('-', '/', trim($y)); })
            ->filter()
            ->unique();

        // Build unified list of academic year options for SANS Unit
        $academicYearOptions = collect();
        foreach ($uniqueAcademicYears as $ay) {
            $academicYearOptions->push([
                'value' => $ay->name,
                'label' => $ay->name,
                'is_active' => (bool) $ay->has_active,
            ]);
        }
        foreach ($spmbDistinctYears as $sy) {
            if (!$academicYearOptions->contains('value', $sy)) {
                $academicYearOptions->push([
                    'value' => $sy,
                    'label' => $sy,
                    'is_active' => false,
                ]);
            }
        }
        $academicYearOptions = $academicYearOptions->sortByDesc('value')->values();

        // Default period: if request has 'period', use it; otherwise default to active year or 'all'
        $defaultPeriod = $activeAcademicYear ? $activeAcademicYear->name : ($academicYearOptions->first()['value'] ?? 'all');
        $selectedYear = $request->get('period', $defaultPeriod);

        // 2. Base Query
        $query = SpmbCandidate::with('student.classroom');

        if ($selectedYear && $selectedYear !== 'all') {
            $slashYear = str_replace('-', '/', $selectedYear);
            $hyphenYear = str_replace('/', '-', $selectedYear);
            $query->where(function ($q) use ($slashYear, $hyphenYear) {
                $q->where('academic_year', $slashYear)
                  ->orWhere('academic_year', $hyphenYear);
            });
        }

        // Search Filter
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('registration_number', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('father_name', 'like', "%{$search}%")
                  ->orWhere('mother_name', 'like', "%{$search}%")
                  ->orWhere('parent_phone', 'like', "%{$search}%");
            });
        }

        $statusCol = Schema::hasColumn('spmb_candidates', 'registration_status') ? 'registration_status' : 'spmb_status';
        $paymentCol = Schema::hasColumn('spmb_candidates', 'payment_status') ? 'payment_status' : 'spmb_payment_status';

        // Status Filter
        if ($status = $request->get('status')) {
            if ($status !== 'all') {
                $query->where($statusCol, $status);
            }
        }

        // Payment Filter
        if ($payment = $request->get('payment_status')) {
            if ($payment !== 'all') {
                $query->where($paymentCol, $payment);
            }
        }

        // Wave Filter
        if ($wave = $request->get('wave')) {
            if ($wave !== 'all') {
                $query->where('wave', $wave);
            }
        }

        // Student Type (Kategori Murid: Reguler / PDBK) Filter
        if ($studentType = $request->get('student_type')) {
            if ($studentType === 'PDBK' || $studentType === 'MBK') {
                $query->where(function ($q) {
                    $q->where('student_type', 'like', '%PDBK%')
                      ->orWhere('student_type', 'like', '%MBK%')
                      ->orWhere('student_type', 'like', '%ABK%')
                      ->orWhere('student_type', 'like', '%INKLUSI%')
                      ->orWhere('target_class', 'like', '%MBK%')
                      ->orWhere('target_class', 'like', '%INKLUSI%')
                      ->orWhereNotNull('special_needs_type');
                });
            } elseif ($studentType === 'REGULER') {
                $query->where(function ($q) {
                    $q->where('student_type', 'like', '%REGULER%')
                      ->orWhereNull('student_type');
                })->where('target_class', 'not like', '%MBK%')
                  ->where('target_class', 'not like', '%INKLUSI%')
                  ->whereNull('special_needs_type');
            }
        }

        // 3. Stats Calculation (based on selected year)
        $statsQuery = SpmbCandidate::query();
        if ($selectedYear && $selectedYear !== 'all') {
            $slashYear = str_replace('-', '/', $selectedYear);
            $hyphenYear = str_replace('/', '-', $selectedYear);
            $statsQuery->where(function ($q) use ($slashYear, $hyphenYear) {
                $q->where('academic_year', $slashYear)
                  ->orWhere('academic_year', $hyphenYear);
            });
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'verified' => (clone $statsQuery)->whereIn($statusCol, ['verified', 'accepted', 'diterima', 'terverifikasi'])->count(),
            'paid' => (clone $statsQuery)->whereIn($paymentCol, ['paid', 'lunas', 'settlement', 'success'])->count(),
            'enrolled' => (clone $statsQuery)->where(function($q) {
                $q->where('is_enrolled', true)->orWhere('is_active_student', true);
            })->count(),
        ];

        // 4. Get available waves for filter dropdown
        $availableWaves = (clone $statsQuery)->whereNotNull('wave')->distinct()->pluck('wave')->toArray();

        $perPage = $request->get('per_page', 15);
        if ($perPage === 'all' || (int)$perPage >= 999999) {
            $totalCount = (clone $query)->count();
            $candidates = $query->orderBy('created_at', 'desc')->paginate(max($totalCount, 1))->withQueryString();
        } else {
            $perPageVal = in_array((int)$perPage, [10, 15, 25, 50, 100, 200]) ? (int)$perPage : 15;
            $candidates = $query->orderBy('created_at', 'desc')->paginate($perPageVal)->withQueryString();
        }

        $academicYears = $academicYearOptions->pluck('value')->toArray();

        return mobile_view('admin.spmb-candidates.index', compact(
            'candidates', 
            'academicYears', 
            'academicYearOptions', 
            'uniqueAcademicYears',
            'selectedYear', 
            'stats', 
            'availableWaves',
            'activeAcademicYear'
        ));
    }

    /**
     * Show detail of candidate.
     */
    public function show($id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::with('student.classroom.classLevel')->findOrFail($id);
            return response()->json([
                'success' => true,
                'candidate' => $candidate,
                'wa_url' => $candidate->whatsapp_url,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data calon pendaftar tidak ditemukan: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Store a newly created candidate manually.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'full_name' => 'required|string|max:255',
                'nickname' => 'nullable|string|max:100',
                'gender' => 'nullable|string|in:male,female,L,P,Laki-laki,Perempuan',
                'birth_place' => 'nullable|string|max:100',
                'birth_date' => 'nullable|date',
                'nik' => 'nullable|string|max:30',
                'nisn' => 'nullable|string|max:30',
                'student_type' => 'nullable|string|max:50',
                'special_needs_type' => 'nullable|string|max:255',
                'target_class' => 'nullable|string|max:100',
                'academic_year' => 'nullable|string|max:50',
                'wave' => 'nullable|string|max:100',
                'father_name' => 'nullable|string|max:255',
                'father_phone' => 'nullable|string|max:50',
                'father_job' => 'nullable|string|max:100',
                'mother_name' => 'nullable|string|max:255',
                'mother_phone' => 'nullable|string|max:50',
                'mother_job' => 'nullable|string|max:100',
                'guardian_name' => 'nullable|string|max:255',
                'guardian_phone' => 'nullable|string|max:50',
                'parent_phone' => 'nullable|string|max:50',
                'address' => 'nullable|string',
                'city' => 'nullable|string|max:100',
                'province' => 'nullable|string|max:100',
                'previous_school' => 'nullable|string|max:255',
                'spmb_status' => 'nullable|string|max:50',
                'registration_status' => 'nullable|string|max:50',
                'spmb_payment_status' => 'nullable|string|max:50',
                'payment_status' => 'nullable|string|max:50',
            ]);

            // Normalize student_type
            if ($request->has('student_type')) {
                $stUpper = strtoupper(trim((string)$request->input('student_type')));
                $validated['student_type'] = (str_contains($stUpper, 'PDBK') || str_contains($stUpper, 'MBK') || str_contains($stUpper, 'ABK') || str_contains($stUpper, 'INKLUSI')) ? 'PDBK' : 'REGULER';
            }

            // Normalize gender
            if (!empty($validated['gender'])) {
                $g = strtolower($validated['gender']);
                if (in_array($g, ['l', 'laki-laki', 'male'])) {
                    $validated['gender'] = 'male';
                } elseif (in_array($g, ['p', 'perempuan', 'female'])) {
                    $validated['gender'] = 'female';
                }
            }

            // Generate registration number if empty
            if (empty($validated['registration_number'])) {
                $yearPart = date('y');
                $randomSeq = str_pad((string)rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $validated['registration_number'] = "SPMB-{$yearPart}-{$randomSeq}";
            }

            $hasRegStatus = Schema::hasColumn('spmb_candidates', 'registration_status');
            $hasSpmbStatus = Schema::hasColumn('spmb_candidates', 'spmb_status');
            $statusVal = $request->input('registration_status', $request->input('spmb_status', 'verified'));
            if ($hasRegStatus) $validated['registration_status'] = $statusVal;
            if ($hasSpmbStatus) $validated['spmb_status'] = $statusVal;

            $hasPayStatus = Schema::hasColumn('spmb_candidates', 'payment_status');
            $hasSpmbPayStatus = Schema::hasColumn('spmb_candidates', 'spmb_payment_status');
            $payVal = $request->input('payment_status', $request->input('spmb_payment_status', 'unpaid'));
            if ($hasPayStatus) $validated['payment_status'] = $payVal;
            if ($hasSpmbPayStatus) $validated['spmb_payment_status'] = $payVal;

            $candidate = SpmbCandidate::create($validated);

            return response()->json([
                'success' => true,
                'message' => "Calon pendaftar {$candidate->full_name} berhasil ditambahkan.",
                'candidate' => $candidate,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', array_map(fn($v) => implode(' ', $v), $e->errors())),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan pendaftar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Trigger manual pull sync from SPMB.
     */
    public function sync(Request $request): JsonResponse
    {
        try {
            $filters = [];
            if ($request->filled('period') && $request->period !== 'all') {
                $filters['period'] = $request->period;
            }
            if ($request->filled('status') && $request->status !== 'all') {
                $filters['status'] = $request->status;
            }

            $result = $this->service->syncCandidates($filters);

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal sinkronisasi data SPMB: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test SPMB connection endpoint.
     */
    public function testConnection(): JsonResponse
    {
        try {
            $result = $this->service->testConnection();
            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menguji koneksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get data prefilled for enrollment modal.
     */
    public function getEnrollData($id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::with('student.classroom')->findOrFail($id);

            $academicYears = AcademicYear::orderBy('name', 'desc')->orderBy('semester', 'asc')->get();

            // Match academic year from candidate's period
            $matchedYear = null;
            if ($candidate->academic_year) {
                $cleanYear = str_replace('-', '/', $candidate->academic_year);
                $matchedYear = AcademicYear::where('name', $cleanYear)->first();
            }
            if (!$matchedYear) {
                $matchedYear = AcademicYear::where('is_active', true)->first();
            }

            // Unique yearly academic years for enrollment selector
            $uniqueYears = $academicYears->groupBy('name')->map(function ($group) {
                $activeInGroup = $group->firstWhere('is_active', true);
                $chosen = $activeInGroup ?: $group->first();
                return [
                    'id' => $chosen->id,
                    'name' => $chosen->name . ($activeInGroup ? ' (Aktif)' : ''),
                    'raw_name' => $chosen->name,
                    'is_active' => (bool) $activeInGroup,
                ];
            })->values();

            // Matching academic year IDs (all semesters for that annual year)
            $matchingYearIds = $matchedYear ? $academicYears->where('name', $matchedYear->name)->pluck('id')->toArray() : [];

            // Get active classrooms for the target academic year
            $classroomsQuery = Classroom::with(['classLevel', 'homeroomTeacher', 'academicYear'])
                ->withCount(['students as active_students_count' => function ($q) {
                    $q->where('status', 'aktif')
                      ->whereColumn('students.academic_year_id', 'classrooms.academic_year_id');
                }])
                ->where('classrooms.is_active', true);

            if (!empty($matchingYearIds)) {
                $classroomsQuery->whereIn('classrooms.academic_year_id', $matchingYearIds);
            }

            $classrooms = $classroomsQuery
                ->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
                ->orderBy('class_levels.order', 'asc')
                ->orderBy('classrooms.code', 'asc')
                ->orderBy('classrooms.name', 'asc')
                ->select('classrooms.*')
                ->get();

            $finalClassrooms = $classrooms;

            // Generate suggested NIS for SMP (e.g. 26.SMP.001)
            $yearDigits = $matchedYear ? substr(explode('/', $matchedYear->name)[0] ?? '2026', -2) : date('y');
            $unitSlug = function_exists('setting') ? strtoupper((string)setting('school_unit', 'smp')) : 'SMP';
            if (!in_array($unitSlug, ['SD', 'SMP', 'PAUD', 'SMA', 'SMK'])) {
                $unitSlug = 'SMP';
            }
            $prefix = "{$yearDigits}.{$unitSlug}.";

            $latestStudent = Student::where('nis', 'like', "{$prefix}%")
                ->orderBy('nis', 'desc')
                ->first();

            $nextSeq = 1;
            if ($latestStudent && preg_match('/(\d+)$/', $latestStudent->nis, $matches)) {
                $nextSeq = intval($matches[1]) + 1;
            }
            $suggestedNis = $prefix . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

            return response()->json([
                'success' => true,
                'candidate' => $candidate,
                'student' => $candidate->student,
                'suggested_nis' => $suggestedNis,
                'academic_years' => $uniqueYears,
                'selected_year_id' => $matchedYear?->id,
                'classrooms' => $finalClassrooms,
                'all_classrooms' => $classrooms,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat alokasi kelas pendaftar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enroll candidate into active students.
     */
    public function enroll(Request $request, $id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::findOrFail($id);

            $validated = $request->validate([
                'nis' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('students', 'nis')->ignore($candidate->student_id),
                ],
                'classroom_id' => 'required|exists:classrooms,id',
                'academic_year_id' => 'required|exists:academic_years,id',
                'enrolled_date' => 'nullable|date',
                'notes' => 'nullable|string',
            ]);

            return DB::transaction(function () use ($candidate, $validated) {
                $classroom = Classroom::with(['classLevel', 'homeroomTeacher', 'academicYear'])->find($validated['classroom_id']);

                if ($classroom && $classroom->academic_year_id) {
                    $reqAy = AcademicYear::find($validated['academic_year_id']);
                    $crAy = $classroom->academicYear;
                    if ($crAy && $reqAy && $crAy->name !== $reqAy->name && $crAy->id != $reqAy->id) {
                        return response()->json([
                            'success' => false,
                            'message' => "Kelas yang dipilih ({$classroom->name}) terdaftar pada tahun ajaran {$crAy->name}, berbeda dengan tahun ajaran pendaftaran ({$reqAy->name})."
                        ], 422);
                    }
                }

                $raw = is_array($candidate->raw_payload) ? $candidate->raw_payload : [];
                $dossier = is_array($raw['dossier_data'] ?? null) ? $raw['dossier_data'] : [];
                $bio = $raw['student_bio'] ?? [];
                $parents = $raw['parent_info'] ?? [];
                $father = $parents['father'] ?? [];
                $mother = $parents['mother'] ?? [];
                $guardian = $parents['guardian'] ?? [];
                $emergency = $parents['emergency_contact'] ?? ($raw['emergency_contact'] ?? []);
                $schoolOrigin = $raw['school_origin'] ?? [];

                $studentData = [
                    'nis' => $validated['nis'],
                    'nisn' => $candidate->nisn ?: ($dossier['nisn'] ?? null),
                    'nik' => $candidate->nik ?: ($dossier['nik'] ?? null),
                    'no_kk' => $candidate->no_kk ?: ($dossier['no_kk'] ?? null),
                    'birth_certificate_no' => $dossier['birth_certificate_no'] ?? ($dossier['no_akta'] ?? ($bio['birth_certificate_no'] ?? ($bio['no_akta'] ?? null))),
                    'spmb_candidate_id' => $candidate->id,
                    'classroom_id' => $validated['classroom_id'],
                    'class_level_id' => $classroom?->class_level_id,
                    'academic_year_id' => $validated['academic_year_id'],
                    'full_name' => $candidate->full_name,
                    'nickname' => $candidate->nickname ?: ($dossier['nickname'] ?? null),
                    'gender' => in_array(strtolower((string)($candidate->gender ?: ($dossier['gender'] ?? ''))), ['female', 'p', 'perempuan']) ? 'P' : 'L',
                    'student_type' => $candidate->student_type ?? 'REGULER',
                    'special_needs_type' => $candidate->special_needs_type ?: ($dossier['special_needs_type'] ?? null),
                    'special_needs_notes' => $dossier['special_needs_notes'] ?? null,
                    'birth_place' => $candidate->birth_place ?: ($dossier['birth_place'] ?? null),
                    'birth_date' => $candidate->birth_date ?: ($dossier['birth_date'] ?? null),
                    'religion' => $candidate->religion ?: ($dossier['religion'] ?? 'Islam'),
                    'citizenship' => $dossier['citizenship'] ?? ($bio['citizenship'] ?? 'Indonesia (WNI)'),
                    'address' => $candidate->address ?: ($dossier['address'] ?? null),
                    'dusun' => $dossier['dusun'] ?? ($bio['address']['dusun'] ?? null),
                    'rt' => $candidate->rt ?: ($dossier['rt'] ?? null),
                    'rw' => $candidate->rw ?: ($dossier['rw'] ?? null),
                    'village' => $candidate->village ?: ($dossier['village'] ?? ($dossier['kelurahan'] ?? null)),
                    'district' => $candidate->district ?: ($dossier['district'] ?? ($dossier['kecamatan'] ?? null)),
                    'district_category' => $dossier['district_category'] ?? null,
                    'city' => $candidate->city ?: ($dossier['city'] ?? 'Kota Malang'),
                    'province' => $candidate->province ?: ($dossier['province'] ?? 'Jawa Timur'),
                    'postal_code' => $candidate->postal_code ?: ($dossier['postal_code'] ?? null),
                    'residence_status' => $dossier['residence_status'] ?? null,
                    'living_with' => $dossier['living_with'] ?? null,
                    'distance_to_school' => $dossier['distance_to_school'] ?? null,
                    'transportation' => $dossier['transportation'] ?? null,
                    'travel_time_minutes' => $dossier['travel_time_minutes'] ?? null,
                    'home_phone' => $dossier['home_phone'] ?? null,
                    'child_number' => $candidate->child_number ?: ($dossier['child_number'] ?? ($dossier['child_order'] ?? null)),
                    'siblings_count' => $candidate->siblings_count ?: ($dossier['siblings_count'] ?? null),
                    'step_siblings_count' => $dossier['step_siblings_count'] ?? null,
                    'adoptive_siblings_count' => $dossier['adoptive_siblings_count'] ?? null,
                    'home_language' => $dossier['home_language'] ?? null,
                    'ethnic_group' => $dossier['ethnic_group'] ?? null,
                    'blood_type' => $candidate->blood_type ?: ($dossier['blood_type'] ?? null),
                    'weight' => $candidate->weight ?: ($dossier['weight'] ?? null),
                    'height' => $candidate->height ?: ($dossier['height'] ?? null),
                    'skin_color' => $dossier['skin_color'] ?? null,
                    'hair_type' => $dossier['hair_type'] ?? null,
                    'hair_color' => $dossier['hair_color'] ?? null,
                    'severe_disease_history' => $dossier['severe_disease_history'] ?? null,
                    'frequent_disease' => $dossier['frequent_disease'] ?? null,
                    'previous_school' => $candidate->previous_school ?: ($dossier['previous_school'] ?? null),
                    'previous_school_npsn' => $candidate->previous_school_npsn ?: ($dossier['previous_school_npsn'] ?? null),
                    'origin_category' => $dossier['origin_category'] ?? null,
                    'previous_school_address' => $candidate->previous_school_address ?: ($dossier['previous_school_address'] ?? null),
                    'sttb_number_date' => $dossier['sttb_number_date'] ?? null,
                    'graduation_year' => $dossier['graduation_year'] ?? null,
                    'diploma_number' => $dossier['diploma_number'] ?? null,
                    'continued_school' => $dossier['continued_school'] ?? null,
                    'student_photo_url' => $candidate->student_photo_url ?? ($candidate->documents['photo'] ?? ($candidate->documents['foto'] ?? null)),

                    // Father
                    'father_name' => $candidate->father_name ?: ($dossier['father_name'] ?? null),
                    'father_title_prefix' => $dossier['father_title_prefix'] ?? null,
                    'father_title_suffix' => $dossier['father_title_suffix'] ?? null,
                    'father_nik' => $candidate->father_nik ?: ($dossier['father_nik'] ?? null),
                    'father_phone' => $candidate->father_phone ?: ($dossier['father_phone'] ?? null),
                    'father_job' => $candidate->father_job ?: ($dossier['father_job'] ?? null),
                    'father_education' => $candidate->father_education ?: ($dossier['father_education'] ?? null),
                    'father_birth_place' => $dossier['father_birth_place'] ?? null,
                    'father_birth_date' => $dossier['father_birth_date'] ?? null,
                    'father_religion' => $dossier['father_religion'] ?? null,
                    'father_company' => $dossier['father_company'] ?? null,
                    'father_company_address' => $dossier['father_company_address'] ?? null,
                    'father_company_phone' => $dossier['father_company_phone'] ?? null,
                    'father_income' => $dossier['father_income'] ?? null,
                    'father_email' => $dossier['father_email'] ?? null,
                    'father_address' => $dossier['father_address'] ?? null,
                    'father_social_media' => $dossier['father_social_media'] ?? null,

                    // Mother
                    'mother_name' => $candidate->mother_name ?: ($dossier['mother_name'] ?? null),
                    'mother_title_prefix' => $dossier['mother_title_prefix'] ?? null,
                    'mother_title_suffix' => $dossier['mother_title_suffix'] ?? null,
                    'mother_nik' => $candidate->mother_nik ?: ($dossier['mother_nik'] ?? null),
                    'mother_phone' => $candidate->mother_phone ?: ($dossier['mother_phone'] ?? null),
                    'mother_job' => $candidate->mother_job ?: ($dossier['mother_job'] ?? null),
                    'mother_education' => $candidate->mother_education ?: ($dossier['mother_education'] ?? null),
                    'mother_birth_place' => $dossier['mother_birth_place'] ?? null,
                    'mother_birth_date' => $dossier['mother_birth_date'] ?? null,
                    'mother_religion' => $dossier['mother_religion'] ?? null,
                    'mother_company' => $dossier['mother_company'] ?? null,
                    'mother_company_address' => $dossier['mother_company_address'] ?? null,
                    'mother_company_phone' => $dossier['mother_company_phone'] ?? null,
                    'mother_income' => $dossier['mother_income'] ?? null,
                    'mother_email' => $dossier['mother_email'] ?? null,
                    'mother_address' => $dossier['mother_address'] ?? null,
                    'mother_social_media' => $dossier['mother_social_media'] ?? null,

                    // Guardian
                    'guardian_name' => $candidate->guardian_name ?: ($dossier['guardian_name'] ?? null),
                    'guardian_title_prefix' => $dossier['guardian_title_prefix'] ?? null,
                    'guardian_title_suffix' => $dossier['guardian_title_suffix'] ?? null,
                    'guardian_relation' => $dossier['guardian_relation'] ?? null,
                    'guardian_nik' => $dossier['guardian_nik'] ?? null,
                    'is_accompanied_by_guardian' => !empty($dossier['is_accompanied_by_guardian']),
                    'guardian_birth_place' => $dossier['guardian_birth_place'] ?? null,
                    'guardian_birth_date' => $dossier['guardian_birth_date'] ?? null,
                    'guardian_education' => $dossier['guardian_education'] ?? null,
                    'guardian_job' => $dossier['guardian_job'] ?? null,
                    'guardian_company' => $dossier['guardian_company'] ?? null,
                    'guardian_company_address' => $dossier['guardian_company_address'] ?? null,
                    'guardian_company_phone' => $dossier['guardian_company_phone'] ?? null,
                    'guardian_income' => $dossier['guardian_income'] ?? null,
                    'guardian_email' => $dossier['guardian_email'] ?? null,
                    'guardian_social_media' => $dossier['guardian_social_media'] ?? null,
                    'guardian_religion' => $dossier['guardian_religion'] ?? null,
                    'guardian_address' => $dossier['guardian_address'] ?? null,
                    'guardian_phone' => $candidate->guardian_phone ?: ($dossier['guardian_phone'] ?? null),

                    // Emergency contact
                    'emergency_contact_name' => $dossier['emergency_contact_name'] ?? ($emergency['name'] ?? null),
                    'emergency_contact_phone' => $dossier['emergency_contact_phone'] ?? ($emergency['phone'] ?? null),
                    'emergency_contact_relation' => $dossier['emergency_contact_relation'] ?? ($emergency['relation'] ?? null),

                    // Aspirations & Questionnaires
                    'student_hobby' => $dossier['student_hobby'] ?? ($raw['student_hobby'] ?? null),
                    'student_aspiration' => $dossier['student_aspiration'] ?? ($raw['student_aspiration'] ?? null),
                    'parent_aspiration' => $dossier['parent_aspiration'] ?? ($raw['parent_aspiration'] ?? null),
                    'planned_school_after' => $dossier['planned_school_after'] ?? ($raw['planned_school_after'] ?? null),
                    'parent_message' => $dossier['parent_message'] ?? ($raw['parent_message'] ?? null),
                    'parent_suggestion' => $dossier['parent_suggestion'] ?? ($raw['parent_suggestion'] ?? null),
                    'family_data' => $dossier['family_data'] ?? ($raw['family_data'] ?? null),
                    'health_habits' => $dossier['health_habits'] ?? ($raw['health_habits'] ?? null),
                    'development_psychology' => $dossier['development_psychology'] ?? ($raw['development_psychology'] ?? null),
                    'survey_answers' => $dossier['survey_answers'] ?? ($raw['survey_answers'] ?? null),
                    'extra_fields' => $dossier['extra_fields'] ?? ($raw['extra_fields'] ?? null),

                    'parent_phone' => $candidate->parent_phone,
                    'parent_email' => $candidate->parent_email,
                    'documents' => $candidate->documents,
                    'status' => 'aktif',
                    'enrollment_type' => 'spmb',
                    'enrollment_date' => $validated['enrolled_date'] ?? now()->toDateString(),
                    'notes' => $validated['notes'] ?? "Terdaftar via integrasi SPMB ({$candidate->registration_number})",
                ];

                if ($candidate->student_id && ($existingStudent = Student::find($candidate->student_id))) {
                    $existingStudent->update($studentData);
                    $student = $existingStudent;
                } else {
                    $student = Student::create($studentData);
                }

                $candidate->is_enrolled = true;
                $candidate->is_active_student = true;
                $candidate->enrolled_at = now();
                $candidate->activated_at = now();
                $candidate->student_id = $student->id;
                $candidate->save();

                // Rekam riwayat rombel / enrollment history
                $student->load(['classroom.classLevel', 'classroom.homeroomTeacher']);
                StudentClassroomHistory::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $validated['academic_year_id'],
                    ],
                    [
                        'classroom_id' => $validated['classroom_id'],
                        'classroom_name' => $student->classroom ? $student->classroom->name : ($classroom ? $classroom->name : null),
                        'grade_level' => $student->classroom && $student->classroom->classLevel ? $student->classroom->classLevel->name : ($classroom && $classroom->classLevel ? $classroom->classLevel->name : '7'),
                        'homeroom_teacher_name' => $student->classroom && $student->classroom->homeroomTeacher ? $student->classroom->homeroomTeacher->name : ($classroom && $classroom->homeroomTeacher ? $classroom->homeroomTeacher->name : null),
                        'status' => 'aktif',
                        'start_date' => $validated['enrolled_date'] ?? now()->toDateString(),
                        'notes' => 'Penerimaan Siswa Baru SPMB',
                    ]
                );

                $unitName = function_exists('setting') ? setting('unit_name', 'SMP Anak Saleh') : 'SMP Anak Saleh';

                return response()->json([
                    'success' => true,
                    'message' => "Ananda {$candidate->full_name} berhasil resmi terdaftar sebagai Siswa Aktif {$unitName} (NIS: {$student->nis}).",
                    'student' => $student,
                ]);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', array_map(fn($v) => implode(' ', $v), $e->errors())),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal meresmikan siswa aktif: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel enrollment status and remove student record.
     */
    public function unenroll($id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::findOrFail($id);

            return DB::transaction(function () use ($candidate) {
                if ($candidate->student_id) {
                    $student = Student::find($candidate->student_id);
                    if ($student) {
                        StudentClassroomHistory::where('student_id', $student->id)->delete();
                        $student->delete();
                    }
                }

                $candidate->is_enrolled = false;
                $candidate->is_active_student = false;
                $candidate->enrolled_at = null;
                $candidate->activated_at = null;
                $candidate->student_id = null;
                $candidate->save();

                return response()->json([
                    'success' => true,
                    'message' => "Status Siswa Aktif untuk {$candidate->full_name} berhasil dibatalkan.",
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan status siswa aktif: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update SPMB Candidate data.
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::findOrFail($id);

            $validated = $request->validate([
                'full_name' => 'required|string|max:255',
                'nickname' => 'nullable|string|max:100',
                'gender' => 'nullable|string|in:male,female,L,P,Laki-laki,Perempuan',
                'birth_place' => 'nullable|string|max:100',
                'birth_date' => 'nullable|date',
                'nik' => 'nullable|string|max:30',
                'nisn' => 'nullable|string|max:30',
                'student_type' => 'nullable|string|max:50',
                'special_needs_type' => 'nullable|string|max:255',
                'target_class' => 'nullable|string|max:100',
                'academic_year' => 'nullable|string|max:50',
                'wave' => 'nullable|string|max:100',
                'father_name' => 'nullable|string|max:255',
                'father_phone' => 'nullable|string|max:50',
                'father_job' => 'nullable|string|max:100',
                'mother_name' => 'nullable|string|max:255',
                'mother_phone' => 'nullable|string|max:50',
                'mother_job' => 'nullable|string|max:100',
                'guardian_name' => 'nullable|string|max:255',
                'guardian_phone' => 'nullable|string|max:50',
                'parent_phone' => 'nullable|string|max:50',
                'address' => 'nullable|string',
                'city' => 'nullable|string|max:100',
                'province' => 'nullable|string|max:100',
                'previous_school' => 'nullable|string|max:255',
                'spmb_status' => 'nullable|string|max:50',
                'registration_status' => 'nullable|string|max:50',
                'spmb_payment_status' => 'nullable|string|max:50',
                'payment_status' => 'nullable|string|max:50',
            ]);

            return DB::transaction(function () use ($candidate, $validated, $request) {
                // Normalize student_type
                if ($request->has('student_type')) {
                    $stUpper = strtoupper(trim((string)$request->input('student_type')));
                    $validated['student_type'] = (str_contains($stUpper, 'PDBK') || str_contains($stUpper, 'MBK') || str_contains($stUpper, 'ABK') || str_contains($stUpper, 'INKLUSI')) ? 'PDBK' : 'REGULER';
                }

                // Normalize gender
                if (!empty($validated['gender'])) {
                    $g = strtolower($validated['gender']);
                    if (in_array($g, ['l', 'laki-laki', 'male'])) {
                        $validated['gender'] = 'male';
                    } elseif (in_array($g, ['p', 'perempuan', 'female'])) {
                        $validated['gender'] = 'female';
                    }
                }

                // Handle status column compatibility
                $hasRegStatus = Schema::hasColumn('spmb_candidates', 'registration_status');
                $hasSpmbStatus = Schema::hasColumn('spmb_candidates', 'spmb_status');
                $statusVal = $request->input('registration_status', $request->input('spmb_status'));
                if ($statusVal) {
                    if ($hasRegStatus) $validated['registration_status'] = $statusVal;
                    if ($hasSpmbStatus) $validated['spmb_status'] = $statusVal;
                }

                $hasPayStatus = Schema::hasColumn('spmb_candidates', 'payment_status');
                $hasSpmbPayStatus = Schema::hasColumn('spmb_candidates', 'spmb_payment_status');
                $payVal = $request->input('payment_status', $request->input('spmb_payment_status'));
                if ($payVal) {
                    if ($hasPayStatus) $validated['payment_status'] = $payVal;
                    if ($hasSpmbPayStatus) $validated['spmb_payment_status'] = $payVal;
                }

                $candidate->update($validated);

                // If enrolled to an active student, sync matching fields
                if ($candidate->student_id && ($student = Student::find($candidate->student_id))) {
                    $studentUpdate = [
                        'full_name' => $candidate->full_name,
                        'nickname' => $candidate->nickname,
                        'gender' => $candidate->gender === 'female' ? 'P' : 'L',
                        'birth_place' => $candidate->birth_place,
                        'birth_date' => $candidate->birth_date,
                        'nik' => $candidate->nik,
                        'nisn' => $candidate->nisn,
                        'father_name' => $candidate->father_name,
                        'father_phone' => $candidate->father_phone,
                        'father_job' => $candidate->father_job,
                        'mother_name' => $candidate->mother_name,
                        'mother_phone' => $candidate->mother_phone,
                        'mother_job' => $candidate->mother_job,
                        'guardian_name' => $candidate->guardian_name,
                        'guardian_phone' => $candidate->guardian_phone,
                        'parent_phone' => $candidate->parent_phone,
                        'address' => $candidate->address,
                        'city' => $candidate->city,
                        'province' => $candidate->province,
                        'previous_school' => $candidate->previous_school,
                    ];
                    $student->update(array_filter($studentUpdate, fn($v) => !is_null($v)));
                }

                return response()->json([
                    'success' => true,
                    'message' => "Data pendaftar {$candidate->full_name} berhasil diperbarui.",
                    'candidate' => $candidate->fresh(['student.classroom']),
                ]);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', array_map(fn($v) => implode(' ', $v), $e->errors())),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui data pendaftar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete SPMB Candidate.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $candidate = SpmbCandidate::findOrFail($id);
            $name = $candidate->full_name;

            return DB::transaction(function () use ($candidate, $name) {
                // 1. Unlink any student record referencing this candidate
                Student::where('spmb_candidate_id', $candidate->id)->update(['spmb_candidate_id' => null]);

                // 2. If candidate is linked to a student, delete student & student histories cleanly
                if ($candidate->student_id) {
                    $studentId = $candidate->student_id;
                    $candidate->student_id = null;
                    $candidate->save();

                    $student = Student::find($studentId);
                    if ($student) {
                        StudentClassroomHistory::where('student_id', $student->id)->delete();
                        $student->delete();
                    }
                }

                $candidate->delete();

                return response()->json([
                    'success' => true,
                    'message' => "Data calon pendaftar {$name} berhasil dihapus.",
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus pendaftar: ' . $e->getMessage(),
            ], 500);
        }
    }
}

