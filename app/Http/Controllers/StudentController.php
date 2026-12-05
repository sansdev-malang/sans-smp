<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassLevel;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class StudentController extends Controller
{
    /**
     * Build the filtered query and resolve academic years for student listings and exports.
     */
    private function getFilteredStudentsQuery(Request $request): array
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->orderBy('semester', 'asc')->get();
        $activeAcademicYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        // Unique yearly academic years for annual entities (Tahunan - Opsi A)
        $uniqueAcademicYears = $academicYears->groupBy('name')->map(function ($group) {
            $activeInGroup = $group->firstWhere('is_active', true);
            $chosen = $activeInGroup ?: $group->first();
            $chosen->has_active = (bool) $activeInGroup;
            return $chosen;
        })->values();

        // Default to active academic year if not explicitly selected
        $selectedYearId = $request->filled('academic_year_id')
            ? (int) $request->get('academic_year_id')
            : ($activeAcademicYear?->id ?? null);

        $selectedYear = $academicYears->firstWhere('id', $selectedYearId) ?? $activeAcademicYear;
        $selectedYearName = $selectedYear?->name;
        $matchingYearIds = $academicYears->where('name', $selectedYearName)->pluck('id');

        $query = Student::with([
            'classroom.classLevel', 
            'classroom.homeroomTeacher', 
            'academicYear', 
            'spmbCandidate', 
            'gpkTeacher'
        ]);

        // Academic Year Filter (covers all semester records of the selected annual year)
        if ($matchingYearIds->isNotEmpty()) {
            $query->whereIn('academic_year_id', $matchingYearIds);
        }

        // Search query
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('no_kk', 'like', "%{$search}%")
                  ->orWhere('parent_phone', 'like', "%{$search}%")
                  ->orWhere('father_name', 'like', "%{$search}%")
                  ->orWhere('mother_name', 'like', "%{$search}%")
                  ->orWhere('special_needs_type', 'like', "%{$search}%")
                  ->orWhereHas('gpkTeacher', function($tq) use ($search) {
                      $tq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter: Kelas (ClassLevel)
        if ($classLevelId = $request->get('class_level_id')) {
            if ($classLevelId !== 'all') {
                $query->whereHas('classroom', function ($q) use ($classLevelId) {
                    $q->where('class_level_id', $classLevelId);
                });
            }
        }

        // Filter: Rombel (Classroom)
        if ($classroomId = $request->get('classroom_id')) {
            if ($classroomId !== 'all') {
                $query->where('classroom_id', $classroomId);
            }
        }

        // Filter: Tipe Siswa (Reguler / Inklusi PDBK)
        if ($studentType = $request->get('student_type')) {
            if ($studentType === 'PDBK') {
                $query->where(function($q) {
                    $q->where('student_type', 'like', '%PDBK%')
                      ->orWhere('student_type', 'like', '%KHUSUS%')
                      ->orWhere('student_type', 'like', '%INKLUSI%')
                      ->orWhereNotNull('gpk_employee_id')
                      ->orWhereNotNull('special_needs_type');
                });
            } elseif ($studentType === 'REGULER') {
                $query->where(function($q) {
                    $q->where('student_type', 'like', '%REGULER%')
                      ->orWhereNull('student_type');
                })->whereNull('special_needs_type')->whereNull('gpk_employee_id');
            }
        }

        // Filter: Status
        if ($status = $request->get('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        // Filter: Gender
        if ($gender = $request->get('gender')) {
            if ($gender !== 'all') {
                $query->where('gender', $gender);
            }
        }

        return [
            'query' => $query,
            'academicYears' => $academicYears,
            'uniqueAcademicYears' => $uniqueAcademicYears,
            'selectedYear' => $selectedYear,
            'selectedYearId' => $selectedYearId,
            'selectedYearName' => $selectedYearName,
            'matchingYearIds' => $matchingYearIds,
            'activeAcademicYear' => $activeAcademicYear,
        ];
    }

    /**
     * Display a listing of students with filters & pagination.
     */
    public function index(Request $request)
    {
        $filterData = $this->getFilteredStudentsQuery($request);
        $query = $filterData['query'];
        $matchingYearIds = $filterData['matchingYearIds'];
        $uniqueAcademicYears = $filterData['uniqueAcademicYears'];
        $activeAcademicYear = $filterData['activeAcademicYear'];
        $selectedYearId = $filterData['selectedYearId'];
        $selectedYear = $filterData['selectedYear'];
        $selectedYearName = $filterData['selectedYearName'];

        // Stats calculation based on selected academic year
        $statsQuery = Student::query();
        if ($matchingYearIds->isNotEmpty()) {
            $statsQuery->whereIn('academic_year_id', $matchingYearIds);
        }

        $totalStudents = (clone $statsQuery)->count();
        $activeStudents = (clone $statsQuery)->where('status', 'aktif')->count();
        $maleStudents = (clone $statsQuery)->where('status', 'aktif')->whereIn('gender', ['L', 'Laki-laki', 'Male'])->count();
        $femaleStudents = (clone $statsQuery)->where('status', 'aktif')->whereIn('gender', ['P', 'Perempuan', 'Female'])->count();
        $pdbkStudents = (clone $statsQuery)->where('status', 'aktif')->where(function($q) {
            $q->where('student_type', 'like', '%PDBK%')
              ->orWhere('student_type', 'like', '%KHUSUS%')
              ->orWhere('student_type', 'like', '%INKLUSI%')
              ->orWhereNotNull('gpk_employee_id')
              ->orWhereNotNull('special_needs_type');
        })->count();
        
        $rombelQuery = Classroom::where('is_active', true);
        if ($matchingYearIds->isNotEmpty()) {
            $rombelQuery->whereIn('academic_year_id', $matchingYearIds);
        }
        $totalClassrooms = $rombelQuery->count();

        $stats = [
            'total_active' => $activeStudents,
            'total_all' => $totalStudents,
            'male' => $maleStudents,
            'female' => $femaleStudents,
            'pdbk' => $pdbkStudents,
            'classrooms' => $totalClassrooms,
        ];

        // Master lists for filter dropdowns & modal selects
        $classLevels = ClassLevel::orderBy('order')->get();
        
        $classroomListQuery = Classroom::with(['classLevel', 'academicYear'])
            ->where('is_active', true)
            ->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
            ->orderBy('class_levels.order', 'asc')
            ->orderBy('classrooms.code', 'asc')
            ->orderBy('classrooms.name', 'asc')
            ->select('classrooms.*');

        if ($matchingYearIds->isNotEmpty()) {
            $classroomListQuery->whereIn('classrooms.academic_year_id', $matchingYearIds);
        }
        $classrooms = $classroomListQuery->get();

        $allClassrooms = Classroom::with(['classLevel', 'academicYear'])
            ->where('is_active', true)
            ->join('class_levels', 'classrooms.class_level_id', '=', 'class_levels.id')
            ->orderBy('classrooms.academic_year_id', 'desc')
            ->orderBy('class_levels.order', 'asc')
            ->orderBy('classrooms.code', 'asc')
            ->orderBy('classrooms.name', 'asc')
            ->select('classrooms.*')
            ->get();

        // Master daftar guru untuk pilihan Guru Pendamping Khusus (GPK / Shadow Teacher)
        $teachers = Employee::whereIn('status', ['Active', 'aktif', 'active', 'Aktif'])
            ->where(function($q) {
                $q->where('position', 'like', '%GPK%')
                  ->orWhere('position', 'like', '%Pendamping%')
                  ->orWhere('position', 'like', '%Shadow%')
                  ->orWhere('position', 'like', '%Inklusi%')
                  ->orWhereHas('employeeType', function($et) {
                      $et->where('name', 'like', '%GPK%')
                         ->orWhere('name', 'like', '%Pendamping%')
                         ->orWhere('name', 'like', '%Shadow%')
                         ->orWhere('name', 'like', '%Inklusi%');
                  });
            })
            ->orderBy('name')
            ->get();
        if ($teachers->isEmpty()) {
            $teachers = Employee::whereIn('status', ['Active', 'aktif', 'active', 'Aktif'])
                ->whereHas('employeeType', fn($et) => $et->where('name', 'like', '%Guru%'))
                ->orderBy('name')
                ->get();
        }

        $perPage = $request->get('per_page', 15);
        if ($perPage === 'all' || (int)$perPage >= 999999) {
            $totalCount = (clone $query)->count();
            $students = $query->orderBy('status', 'asc')->orderBy('full_name', 'asc')->paginate(max($totalCount, 1))->withQueryString();
        } else {
            $perPageVal = in_array((int)$perPage, [10, 15, 25, 50, 100, 200]) ? (int)$perPage : 15;
            $students = $query->orderBy('status', 'asc')->orderBy('full_name', 'asc')->paginate($perPageVal)->withQueryString();
        }

        return mobile_view('admin.students.index', [
            'students' => $students,
            'stats' => $stats,
            'classLevels' => $classLevels,
            'classrooms' => $classrooms,
            'allClassrooms' => $allClassrooms,
            'teachers' => $teachers,
            'academicYears' => $uniqueAcademicYears,
            'activeAcademicYear' => $activeAcademicYear,
            'selectedYearId' => $selectedYearId,
            'selectedYear' => $selectedYear,
            'selectedYearName' => $selectedYearName,
        ]);
    }

    /**
     * Export filtered students to Excel (.xlsx) with professional Dapodik formatting.
     */
    public function exportExcel(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $filterData = $this->getFilteredStudentsQuery($request);
        $students = $filterData['query']->orderBy('classroom_id', 'asc')->orderBy('full_name', 'asc')->get();
        $selectedYearName = $filterData['selectedYearName'] ?: 'Semua Tahun Ajaran';
        $unitName = function_exists('setting') ? setting('unit_name', 'SMP Anak Saleh') : 'SMP Anak Saleh';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        // Document Titles
        $sheet->setCellValue('A1', "DATA PESERTA DIDIK " . strtoupper($unitName));
        $sheet->setCellValue('A2', "Tahun Ajaran: " . $selectedYearName . " | Total: " . count($students) . " Siswa | Dicetak: " . date('d/m/Y H:i') . " WIB");
        
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E1B4B');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('475569');

        // Table Headers (Comprehensive 75+ Columns covering Ledger, UKS, Parents & Survey)
        $headers = [
            'No',
            'NIS',
            'NISN',
            'NIK',
            'No. Kartu Keluarga',
            'No. Akta Kelahiran',
            'Nama Lengkap Siswa',
            'Nama Panggilan',
            'L/P',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Usia',
            'Agama',
            'Kewarganegaraan',
            'Suku Bangsa',
            'Bahasa Sehari-hari',
            'Anak Ke',
            'Jumlah Saudara Kandung',
            'Jumlah Saudara Tiri',
            'Jumlah Saudara Angkat',
            'Tingkat / Grade',
            'Rombel',
            'Tahun Ajaran',
            'Kategori Siswa',
            'Jenis Kebutuhan Khusus',
            'Guru Pendamping Khusus (GPK)',
            'Wali Kelas',
            'Alamat Domisili',
            'Dusun / Lingkungan',
            'RT',
            'RW',
            'Kelurahan / Desa',
            'Kecamatan',
            'Kota / Kabupaten',
            'Provinsi',
            'Kode Pos',
            'Status Tempat Tinggal',
            'Tinggal Bersama',
            'Jarak ke Sekolah',
            'Transportasi ke Sekolah',
            'Telepon Rumah',
            'No. WhatsApp Utama Ortu',
            'Email Utama Orang Tua',
            'Kontak Darurat (Nama)',
            'No. Kontak Darurat',
            'Hubungan Kontak Darurat',
            'Berat Badan (kg)',
            'Tinggi Badan (cm)',
            'Golongan Darah',
            'Warna Kulit',
            'Bentuk Rambut',
            'Warna Rambut',
            'Riwayat Alergi',
            'Riwayat Penyakit Berat',
            'Penyakit Sering Diderita',
            'Gelar Depan Ayah',
            'Nama Ayah (sesuai Akta)',
            'Gelar Belakang Ayah',
            'NIK Ayah',
            'Tempat Lahir Ayah',
            'Tanggal Lahir Ayah',
            'Agama Ayah',
            'No. HP/WA Ayah',
            'Pendidikan Ayah',
            'Pekerjaan Ayah',
            'Instansi / Kantor Ayah',
            'Alamat Kantor Ayah',
            'Telp Kantor Ayah',
            'Penghasilan Ayah',
            'Email Ayah',
            'Alamat Rumah Ayah',
            'Media Sosial Ayah',
            'Gelar Depan Ibu',
            'Nama Ibu (sesuai Akta)',
            'Gelar Belakang Ibu',
            'NIK Ibu',
            'Tempat Lahir Ibu',
            'Tanggal Lahir Ibu',
            'Agama Ibu',
            'No. HP/WA Ibu',
            'Pendidikan Ibu',
            'Pekerjaan Ibu',
            'Instansi / Kantor Ibu',
            'Alamat Kantor Ibu',
            'Telp Kantor Ibu',
            'Penghasilan Ibu',
            'Email Ibu',
            'Alamat Rumah Ibu',
            'Media Sosial Ibu',
            'Gelar Depan Wali',
            'Nama Wali',
            'Gelar Belakang Wali',
            'NIK Wali',
            'Hubungan Wali',
            'Tempat Lahir Wali',
            'Tanggal Lahir Wali',
            'Agama Wali',
            'No. HP/WA Wali',
            'Pendidikan Wali',
            'Pekerjaan Wali',
            'Instansi / Kantor Wali',
            'Alamat Kantor Wali',
            'Telp Kantor Wali',
            'Penghasilan Wali',
            'Email Wali',
            'Alamat Rumah Wali',
            'Media Sosial Wali',
            'Kategori Asal Sekolah',
            'Nama Asal Sekolah',
            'Alamat Asal Sekolah',
            'Nomor & Tanggal STTB / Ijazah',
            'Hobi Murid',
            'Cita-cita Murid',
            'Harapan / Cita-cita Orang Tua',
            'Rencana Sekolah Lanjutan (SMA/SMK)',
            'Pesan Orang Tua kepada Sekolah',
            'Saran Orang Tua kepada Sekolah',
            'Status Siswa',
            'Tanggal Masuk / Diterima'
        ];

        $headerRow = 4;
        foreach ($headers as $colIdx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValueExplicit($colLetter . $headerRow, $title, DataType::TYPE_STRING);
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));
        
        // Merge Document Titles so Column A is not stretched by long title strings
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->mergeCells("A2:{$lastColLetter}2");
        
        // Header Styling
        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 9.5,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'], // Deep Indigo
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '6366F1'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $row = 5;
        $no = 1;
        $countMale = 0;
        $countFemale = 0;
        $countPdbk = 0;

        $cleanCell = function ($val) {
            $str = (string) ($val ?? '-');
            if (str_starts_with($str, '=') || str_starts_with($str, '+') || str_starts_with($str, '@')) {
                return "'" . $str;
            }
            return $str;
        };

        foreach ($students as $student) {
            $isFemale = in_array(strtoupper((string)$student->gender), ['P', 'PEREMPUAN', 'FEMALE']);
            $genderCode = $isFemale ? 'P' : 'L';
            if ($genderCode === 'L') $countMale++; else $countFemale++;

            $isPdbk = ($student->student_type && (str_contains(strtoupper($student->student_type), 'PDBK') || str_contains(strtoupper($student->student_type), 'KHUSUS') || str_contains(strtoupper($student->student_type), 'INKLUSI'))) || !empty($student->special_needs_type) || !empty($student->gpk_employee_id);
            if ($isPdbk) $countPdbk++;

            $kategoriText = $isPdbk ? 'PDBK' : 'REGULER';
            $statusText = strtoupper($student->status ?: 'AKTIF');

            $birthDateFormatted = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->format('d/m/Y') : '-';
            $enrolledDateFormatted = $student->enrolled_date ? \Carbon\Carbon::parse($student->enrolled_date)->format('d/m/Y') : '-';
            $fatherBirthDateFormatted = $student->father_birth_date ? \Carbon\Carbon::parse($student->father_birth_date)->format('d/m/Y') : '-';
            $motherBirthDateFormatted = $student->mother_birth_date ? \Carbon\Carbon::parse($student->mother_birth_date)->format('d/m/Y') : '-';
            $guardianBirthDateFormatted = $student->guardian_birth_date ? \Carbon\Carbon::parse($student->guardian_birth_date)->format('d/m/Y') : '-';

            $allergiesSummary = '-';
            if (is_array($student->health_habits) && !empty($student->health_habits['allergies']['summary'])) {
                $allergiesSummary = $student->health_habits['allergies']['summary'];
            }

            $c = 1;
            $write = function ($val) use ($sheet, &$c, $row, $cleanCell) {
                $colLetter = Coordinate::stringFromColumnIndex($c++);
                $sheet->setCellValueExplicit($colLetter . $row, $cleanCell($val), DataType::TYPE_STRING);
            };

            $write($no++);
            $write($student->nis);
            $write($student->nisn);
            $write($student->nik);
            $write($student->no_kk);
            $write($student->birth_certificate_no ?: $student->no_akta);
            $write(strtoupper($student->full_name ?? '-'));
            $write($student->nickname);
            $write($genderCode);
            $write($student->birth_place);
            $write($birthDateFormatted);
            $write($student->age);
            $write($student->religion ?: 'Islam');
            $write($student->citizenship ?: 'WNI');
            $write($student->ethnic_group ?: $student->ethnicity);
            $write($student->home_language ?: 'Bahasa Indonesia');
            $write($student->child_number ?: $student->child_order);
            $write($student->siblings_count);
            $write($student->step_siblings_count);
            $write($student->adoptive_siblings_count);
            $write($student->classroom?->classLevel?->name);
            $write($student->classroom?->full_name ?? ($student->classroom?->name ?? '-'));
            $write($student->academicYear?->name);
            $write($kategoriText);
            $write($student->special_needs_type);
            $write($student->gpkTeacher?->name);
            $write($student->classroom?->homeroomTeacher?->name);
            $write($student->address);
            $write($student->dusun);
            $write($student->rt);
            $write($student->rw);
            $write($student->village ?: $student->kelurahan);
            $write($student->district ?: $student->kecamatan);
            $write($student->city);
            $write($student->province);
            $write($student->postal_code);
            $write($student->residence_status ?: $student->housing_status);
            $write($student->living_with);
            $write($student->distance_to_school);
            $write($student->transportation);
            $write($student->home_phone);
            $write($student->parent_phone);
            $write($student->parent_email);
            $write($student->emergency_contact_name);
            $write($student->emergency_contact_phone);
            $write($student->emergency_contact_relation);
            $write($student->weight);
            $write($student->height);
            $write($student->blood_type);
            $write($student->skin_color);
            $write($student->hair_type);
            $write($student->hair_color);
            $write($allergiesSummary);
            $write($student->severe_disease_history);
            $write($student->frequent_disease);
            $write($student->father_title_prefix ?: $student->father_title_front);
            $write($student->father_name);
            $write($student->father_title_suffix ?: $student->father_title_back);
            $write($student->father_nik);
            $write($student->father_birth_place);
            $write($fatherBirthDateFormatted);
            $write($student->father_religion);
            $write($student->father_phone);
            $write($student->father_education);
            $write($student->father_job);
            $write($student->father_company);
            $write($student->father_company_address);
            $write($student->father_company_phone);
            $write($student->father_income);
            $write($student->father_email);
            $write($student->father_address);
            $write($student->father_social_media);
            $write($student->mother_title_prefix ?: $student->mother_title_front);
            $write($student->mother_name);
            $write($student->mother_title_suffix ?: $student->mother_title_back);
            $write($student->mother_nik);
            $write($student->mother_birth_place);
            $write($motherBirthDateFormatted);
            $write($student->mother_religion);
            $write($student->mother_phone);
            $write($student->mother_education);
            $write($student->mother_job);
            $write($student->mother_company);
            $write($student->mother_company_address);
            $write($student->mother_company_phone);
            $write($student->mother_income);
            $write($student->mother_email);
            $write($student->mother_address);
            $write($student->mother_social_media);
            $write($student->guardian_title_prefix);
            $write($student->guardian_name);
            $write($student->guardian_title_suffix);
            $write($student->guardian_nik);
            $write($student->guardian_relation);
            $write($student->guardian_birth_place);
            $write($guardianBirthDateFormatted);
            $write($student->guardian_religion);
            $write($student->guardian_phone);
            $write($student->guardian_education);
            $write($student->guardian_job);
            $write($student->guardian_company);
            $write($student->guardian_company_address);
            $write($student->guardian_company_phone);
            $write($student->guardian_income);
            $write($student->guardian_email);
            $write($student->guardian_address);
            $write($student->guardian_social_media);
            $write($student->origin_category);
            $write($student->previous_school);
            $write($student->previous_school_address);
            $write($student->sttb_number_date ?: $student->diploma_number);
            $write($student->student_hobby);
            $write($student->student_aspiration);
            $write($student->parent_aspiration);
            $write($student->planned_school_after);
            $write($student->parent_message);
            $write($student->parent_suggestion);
            $write($statusText);
            $write($enrolledDateFormatted);

            $row++;
        }

        $lastDataRow = $row - 1;

        if ($lastDataRow >= 5) {
            // Apply single range border & alignment (super fast, no memory leak)
            $sheet->getStyle("A5:{$lastColLetter}{$lastDataRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Center alignment for specific columns
            $sheet->getStyle("A5:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I5:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K5:M{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("Q{$lastDataRow}:W{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Summary Statistics Footer Row
        $summaryRow = $row;
        $sheet->setCellValueExplicit("A{$summaryRow}", "TOTAL PESERTA DIDIK TERDATA: " . count($students) . " Siswa (Putra: {$countMale}, Putri: {$countFemale}, PDBK/Inklusi: {$countPdbk})", DataType::TYPE_STRING);
        $sheet->mergeCells("A{$summaryRow}:{$lastColLetter}{$summaryRow}");
        $sheet->getStyle("A{$summaryRow}:{$lastColLetter}{$summaryRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']]],
        ]);
        $sheet->getRowDimension($summaryRow)->setRowHeight(26);

        // Fast Column Widths
        foreach (range(1, count($headers)) as $colIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setWidth(18);
        }
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(14);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('G')->setWidth(30);

        $cleanYear = str_replace(['/', ' '], '_', $selectedYearName);
        $fileName = 'Data_Siswa_' . str_replace([' ', '.'], '_', $unitName) . '_' . $cleanYear . '_' . date('Ymd_His') . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false); // CRITICAL: disables formula pre-calculation, preventing external workbook crashes

        $response = response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);

        if ($request->filled('download_token')) {
            @setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
            $response->headers->setCookie(cookie('download_token', $request->query('download_token'), 1, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Get dynamic official signers (Tata Usaha from admin_sd role & Kepala Sekolah) for documents.
     */
    protected function getDocumentSigners(): array
    {
        $unitName = function_exists('setting') ? setting('unit_name', 'SMP Anak Saleh') : 'SMP Anak Saleh';

        // 1. Tata Usaha (Admin Unit)
        $tuName = 'Admin SMP Anak Saleh';
        $tuNiy = null;
        $tuNip = null;

        // 2. Kepala Sekolah (User with role kepala_sekolah or Employee with position Kepala Sekolah)
        $headmasterUser = User::where('role', 'kepala_sekolah')
            ->whereNotNull('employee_id')
            ->with('employee')
            ->first();

        $headmasterEmployee = $headmasterUser?->employee
            ?: Employee::where('position', 'like', '%Kepala Sekolah%')->first();

        $headmasterName = $headmasterEmployee ? $headmasterEmployee->name : ($headmasterUser?->name ?? 'Kepala Sekolah');
        $headmasterNiy = $headmasterEmployee?->niy ?? $headmasterEmployee?->nuptk ?? null;
        $headmasterNip = $headmasterEmployee?->nik ?? null;

        $unitName = function_exists('setting') ? setting('unit_name', 'SMP Anak Saleh') : 'SMP Anak Saleh';

        return [
            'tu' => [
                'title' => 'Tata Usaha,',
                'name' => $tuName,
                'niy' => $tuNiy,
                'nip' => $tuNip,
            ],
            'headmaster' => [
                'title' => 'Kepala ' . $unitName . ',',
                'name' => $headmasterName,
                'niy' => $headmasterNiy,
                'nip' => $headmasterNip,
            ],
        ];
    }

    /**
     * Print-friendly view of filtered student data (with letterhead and print CSS).
     */
    public function print(Request $request)
    {
        $filterData = $this->getFilteredStudentsQuery($request);
        $students = $filterData['query']->orderBy('classroom_id', 'asc')->orderBy('full_name', 'asc')->get();

        $selectedClassLevel = null;
        if ($request->filled('class_level_id') && $request->get('class_level_id') !== 'all') {
            $selectedClassLevel = ClassLevel::find($request->get('class_level_id'));
        }

        $selectedClassroom = null;
        if ($request->filled('classroom_id') && $request->get('classroom_id') !== 'all') {
            $selectedClassroom = Classroom::with('classLevel')->find($request->get('classroom_id'));
        }

        $signers = $this->getDocumentSigners();

        return view('admin.students.print', [
            'students' => $students,
            'selectedYear' => $filterData['selectedYear'],
            'selectedYearName' => $filterData['selectedYearName'],
            'activeAcademicYear' => $filterData['activeAcademicYear'],
            'selectedClassLevel' => $selectedClassLevel,
            'selectedClassroom' => $selectedClassroom,
            'selectedStudentType' => $request->get('student_type'),
            'selectedStatus' => $request->get('status'),
            'searchQuery' => $request->get('search'),
            'tuSigner' => $signers['tu'],
            'headmasterSigner' => $signers['headmaster'],
        ]);
    }

    /**
     * Export students to PDF download.
     */
    public function exportPdf(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        if ($request->filled('download_token')) {
            @setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
        }

        $filterData = $this->getFilteredStudentsQuery($request);
        $students = $filterData['query']->orderBy('classroom_id', 'asc')->orderBy('full_name', 'asc')->get();
        $selectedYearName = $filterData['selectedYearName'] ?: 'Semua_Tapel';
        $unitName = function_exists('setting') ? setting('unit_name', 'SMP Anak Saleh') : 'SMP Anak Saleh';

        $selectedClassLevel = null;
        if ($request->filled('class_level_id') && $request->get('class_level_id') !== 'all') {
            $selectedClassLevel = ClassLevel::find($request->get('class_level_id'));
        }

        $selectedClassroom = null;
        if ($request->filled('classroom_id') && $request->get('classroom_id') !== 'all') {
            $selectedClassroom = Classroom::with('classLevel')->find($request->get('classroom_id'));
        }

        $signers = $this->getDocumentSigners();

        $data = [
            'students' => $students,
            'selectedYear' => $filterData['selectedYear'],
            'selectedYearName' => $selectedYearName,
            'activeAcademicYear' => $filterData['activeAcademicYear'],
            'selectedClassLevel' => $selectedClassLevel,
            'selectedClassroom' => $selectedClassroom,
            'selectedStudentType' => $request->get('student_type'),
            'selectedStatus' => $request->get('status'),
            'searchQuery' => $request->get('search'),
            'unitName' => $unitName,
            'appName' => $unitName,
            'tuSigner' => $signers['tu'],
            'headmasterSigner' => $signers['headmaster'],
        ];

        $cleanYear = str_replace(['/', ' '], '_', $selectedYearName);
        $fileName = 'Data_Siswa_' . str_replace([' ', '.'], '_', $unitName) . '_' . $cleanYear . '.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.students.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', true);

        $response = $pdf->download($fileName);

        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_token', $request->query('download_token'), 1, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Resolve school profile, principal info, and logo base64.
     */
    private function getSchoolAndPrincipalInfo(): array
    {
        $schoolName = function_exists('setting') ? setting('unit_name', setting('app_name', 'SMP Anak Saleh Malang')) : 'SMP Anak Saleh Malang';
        $schoolAddress = function_exists('setting') ? setting('app_address', 'Jl. Candi Panggung Indah No. 1-3, Mojolangu, Lowokwaru, Kota Malang, Jawa Timur') : 'Jl. Candi Panggung Indah No. 1-3, Mojolangu, Lowokwaru, Kota Malang, Jawa Timur';
        $schoolPhone = function_exists('setting') ? setting('app_phone', setting('school_phone', '+62 812-3456-7890')) : '+62 812-3456-7890';
        $schoolEmail = function_exists('setting') ? setting('app_email', 'admin@sans.dev') : 'admin@sans.dev';

        $principalUser = User::where('role', 'kepala_sekolah')->first();
        $principalEmp = null;
        if ($principalUser && $principalUser->employee_id) {
            $principalEmp = Employee::find($principalUser->employee_id);
        }
        if (!$principalEmp) {
            $principalEmp = Employee::where(function ($q) {
                $q->where('position', 'like', '%Kepala Sekolah%')
                  ->orWhere('position', 'like', '%Kepsek%');
            })->first();
        }
        $principalName = $principalEmp?->name ?? $principalUser?->name ?? (function_exists('setting') ? setting('school_principal_name', 'Kepala Sekolah SMP Anak Saleh') : 'Kepala Sekolah SMP Anak Saleh');
        $principalNiy = $principalEmp?->niy ?? $principalEmp?->nip ?? (function_exists('setting') ? setting('school_principal_niy', '-') : '-');

        // Logo image as base64 for DomPDF embed
        $logoPath = function_exists('setting') ? setting('app_logo') : null;
        $logoSrc = null;
        if ($logoPath) {
            $fullLogoPath = public_path('storage/' . $logoPath);
            if (!file_exists($fullLogoPath)) {
                $fullLogoPath = storage_path('app/public/' . $logoPath);
            }
            if (file_exists($fullLogoPath)) {
                $type = pathinfo($fullLogoPath, PATHINFO_EXTENSION);
                $data = @file_get_contents($fullLogoPath);
                if ($data) {
                    $logoSrc = 'data:image/' . $type . ';base64,' . base64_encode($data);
                }
            }
        }

        return [
            'schoolName' => $schoolName,
            'schoolAddress' => $schoolAddress,
            'schoolPhone' => $schoolPhone,
            'schoolEmail' => $schoolEmail,
            'principalName' => $principalName,
            'principalNiy' => $principalNiy,
            'logoSrc' => $logoSrc,
        ];
    }

    /**
     * Download official individual student dossier as PDF (A4 Portrait).
     */
    public function dossierPdf(Request $request, $id)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        if ($request->filled('download_token')) {
            @setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
        }

        $student = Student::with([
            'academicYear',
            'classroom.classLevel',
            'classroom.homeroomTeacher',
            'gpkTeacher',
            'classroomHistories' => function ($q) {
                $q->with('academicYear')->orderBy('id', 'asc');
            }
        ])->findOrFail($id);

        $info = $this->getSchoolAndPrincipalInfo();
        $schoolName = $info['schoolName'];
        $schoolAddress = $info['schoolAddress'];
        $schoolPhone = $info['schoolPhone'];
        $schoolEmail = $info['schoolEmail'];
        $principalName = $info['principalName'];
        $principalNiy = $info['principalNiy'];
        $logoSrc = $info['logoSrc'];

        $fileName = 'Dossier-Siswa-' . \Illuminate\Support\Str::slug($student->full_name) . '-' . ($student->nis ?? $student->id) . '.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.students.dossier-pdf', compact(
            'student',
            'schoolName',
            'schoolAddress',
            'schoolPhone',
            'schoolEmail',
            'principalName',
            'principalNiy',
            'logoSrc'
        ))->setPaper('a4', 'portrait')->setOption('isRemoteEnabled', true);

        $response = $pdf->download($fileName);

        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_token', $request->query('download_token'), 1, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Display standalone printable official dossier for a student (A4 Portrait HTML).
     */
    public function dossierPrint($id): View
    {
        $student = Student::with([
            'academicYear',
            'classroom.classLevel',
            'classroom.homeroomTeacher',
            'gpkTeacher',
            'classroomHistories' => function ($q) {
                $q->with('academicYear')->orderBy('id', 'asc');
            }
        ])->findOrFail($id);

        $info = $this->getSchoolAndPrincipalInfo();
        $schoolName = $info['schoolName'];
        $schoolAddress = $info['schoolAddress'];
        $schoolPhone = $info['schoolPhone'];
        $schoolEmail = $info['schoolEmail'];
        $principalName = $info['principalName'];
        $principalNiy = $info['principalNiy'];
        $logoSrc = $info['logoSrc'];

        return view('admin.students.print-dossier', compact(
            'student',
            'schoolName',
            'schoolAddress',
            'schoolPhone',
            'schoolEmail',
            'principalName',
            'principalNiy',
            'logoSrc'
        ));
    }

    /**
     * Download comprehensive individual student dossier as Excel (.xlsx).
     */
    public function dossierExcel(Request $request, $id)
    {
        if ($request->filled('download_token')) {
            @setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
        }

        $student = Student::with([
            'academicYear',
            'classroom.classLevel',
            'classroom.homeroomTeacher',
            'gpkTeacher',
            'classroomHistories' => function ($q) {
                $q->with('academicYear')->orderBy('id', 'asc');
            }
        ])->findOrFail($id);

        $info = $this->getSchoolAndPrincipalInfo();
        $schoolName = $info['schoolName'];
        $principalName = $info['principalName'];
        $principalNiy = $info['principalNiy'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Sanitize worksheet title (Excel forbids: \ / ? * : [ ] and max 31 characters)
        $rawSheetName = 'Dossier ' . ($student->nickname ?: $student->full_name);
        $cleanSheetName = trim(str_replace(['\\', '/', '?', '*', ':', '[', ']'], ' ', $rawSheetName));
        $cleanSheetName = preg_replace('/\s+/', ' ', $cleanSheetName);
        $cleanSheetName = mb_substr($cleanSheetName, 0, 31);
        if (empty($cleanSheetName)) {
            $cleanSheetName = 'Dossier Siswa';
        }
        $sheet->setTitle($cleanSheetName);

        // Document Banner
        $sheet->mergeCells('A1:D1');
        $sheet->mergeCells('A2:D2');
        $sheet->mergeCells('A3:D3');

        $sheet->setCellValue('A1', strtoupper($schoolName));
        $sheet->setCellValue('A2', 'LEMBAR DOSSIER & BUKU INDUK SISWA: ' . strtoupper($student->full_name));
        $sheet->setCellValue('A3', 'Dicetak melalui SIM Akademik pada ' . date('d F Y, H:i') . ' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF1E1B4B'));
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF4338CA'));
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(8.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));
        $sheet->getStyle('A1:D3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(18);

        $row = 5;

        $addSectionHeader = function ($title, $color = 'FF4F46E5') use ($sheet, &$row) {
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true)->setSize(9.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
            $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($color);
            $sheet->getStyle("A{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
            $sheet->getRowDimension($row)->setRowHeight(22);
            $row++;
        };

        $addDataRow = function ($label1, $val1, $label2 = '', $val2 = '') use ($sheet, &$row) {
            $sheet->setCellValue("A{$row}", $label1);
            $sheet->setCellValueExplicit("B{$row}", (string) ($val1 ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("C{$row}", $label2);
            $sheet->setCellValueExplicit("D{$row}", (string) ($val2 ?? '-'), DataType::TYPE_STRING);

            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(8.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));
            $sheet->getStyle("A{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
            $sheet->getStyle("B{$row}")->getFont()->setSize(8.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

            if (!empty($label2)) {
                $sheet->getStyle("C{$row}")->getFont()->setBold(true)->setSize(8.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));
                $sheet->getStyle("C{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
                $sheet->getStyle("D{$row}")->getFont()->setSize(8.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));
            }

            $sheet->getStyle("A{$row}:D{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE2E8F0');
            $sheet->getStyle("A{$row}:D{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight(19);
            $row++;
        };

        // 1. IDENTITAS POKOK & LEGALITAS
        $addSectionHeader('1. IDENTITAS POKOK & LEGALITAS KEPENDUDUKAN (DAPODIK)', 'FF0284C7');
        $addDataRow('Nama Lengkap Siswa', strtoupper($student->full_name), 'Nama Panggilan', $student->nickname ?? '-');
        $addDataRow('Jenis Kelamin', $student->gender == 'L' ? 'Laki-laki' : 'Perempuan', 'Nomor Induk Siswa (NIS)', $student->nis ?? '-');
        $addDataRow('NISN', $student->nisn ?? '-', 'Nomor Induk Kependudukan (NIK)', $student->nik ?? '-');
        $addDataRow('Nomor Kartu Keluarga (KK)', $student->no_kk ?? '-', 'No. Akta Kelahiran', $student->birth_certificate_no ?? ($student->no_akta ?? '-'));
        $addDataRow('Tempat Lahir', $student->birth_place ?? '-', 'Tanggal Lahir', $student->birth_date ? $student->birth_date->translatedFormat('d F Y') : '-');
        $addDataRow('Usia Saat Ini', $student->age, 'Agama & Kepercayaan', $student->religion ?? 'Islam');
        $addDataRow('Kewarganegaraan', $student->citizenship ?? 'Indonesia (WNI)', 'Anak Ke- / Jml Saudara', 'Anak ke-' . ($student->child_order ?? '-') . ' dari ' . ($student->siblings_count ?? '-') . ' bersaudara');
        $addDataRow('Kategori Siswa', $student->student_type ?? 'Reguler', 'Kebutuhan Khusus (PDBK)', $student->special_needs_type ?? 'Tidak Ada');
        $addDataRow('PIN Akses Kios Presensi', $student->pin_access ?? '-', 'Suku Bangsa', $student->ethnicity ?? '-');

        // 2. PENEMPATAN AKADEMIK & ROMBEL
        $row++;
        $addSectionHeader('2. PENEMPATAN AKADEMIK & ROMBONGAN BELAJAR', 'FF4F46E5');
        $addDataRow('Tahun Ajaran Aktif', $student->academicYear?->name ?? '-', 'Status Siswa', strtoupper($student->status ?? 'Aktif'));
        $addDataRow('Tingkat / Grade', $student->classroom?->classLevel?->name ?? 'Tingkat 7', 'Rombongan Belajar (Rombel)', $student->classroom?->name ?? '-');
        $addDataRow('Wali Kelas', $student->classroom?->homeroomTeacher?->name ?? '-', 'Guru Pendamping Khusus (GPK)', $student->gpkTeacher?->name ?? 'Tidak Ada GPK Khusus');

        // 3. ALAMAT & DOMISILI
        $row++;
        $addSectionHeader('3. ALAMAT TINGGAL & LINGKUNGAN DOMISILI', 'FF0D9488');
        $addDataRow('Alamat Lengkap', $student->address ?? '-', 'RT / RW & Dusun', 'RT ' . ($student->rt ?? '-') . ' / RW ' . ($student->rw ?? '-') . ' & Dusun: ' . ($student->dusun ?? '-'));
        $addDataRow('Kelurahan / Desa', $student->village ?? ($student->kelurahan ?? '-'), 'Kecamatan', $student->district ?? ($student->kecamatan ?? '-'));
        $addDataRow('Kota / Kabupaten', $student->city ?? '-', 'Provinsi & Kode Pos', ($student->province ?? '-') . ' & ' . ($student->postal_code ?? '-'));
        $addDataRow('Tinggal Bersama', $student->living_with ?? 'Orang Tua', 'Alat Transportasi', $student->transportation ?? '-');
        $addDataRow('Jarak ke Sekolah', $student->distance_to_school ? $student->distance_to_school . ' km' : '-', 'Waktu Tempuh', $student->travel_time_minutes ? $student->travel_time_minutes . ' menit' : '-');

        // 4. DATA ORANG TUA & WALI
        $row++;
        $addSectionHeader('4. DATA ORANG TUA, WALI & KONTAK DARURAT', 'FF059669');
        $fatherFullName = trim(($student->father_title_front ?? '') . ' ' . ($student->father_name ?? '-') . ' ' . ($student->father_title_back ?? '')) ?: '-';
        $motherFullName = trim(($student->mother_title_front ?? '') . ' ' . ($student->mother_name ?? '-') . ' ' . ($student->mother_title_back ?? '')) ?: '-';
        $addDataRow('Nama Ayah Kandung', $fatherFullName, 'Nama Ibu Kandung', $motherFullName);
        $addDataRow('NIK Ayah', $student->father_nik ?? '-', 'NIK Ibu', $student->mother_nik ?? '-');
        $addDataRow('Pendidikan Ayah', $student->father_education ?? '-', 'Pendidikan Ibu', $student->mother_education ?? '-');
        $addDataRow('Pekerjaan Ayah', $student->father_job ?? '-', 'Pekerjaan Ibu', $student->mother_job ?? '-');
        $addDataRow('Instansi Ayah', $student->father_company ?? '-', 'Instansi Ibu', $student->mother_company ?? '-');
        $addDataRow('Penghasilan Ayah', $student->father_income ?? '-', 'Penghasilan Ibu', $student->mother_income ?? '-');
        $addDataRow('No. HP / WA Ayah', $student->father_phone ?? '-', 'No. HP / WA Ibu', $student->mother_phone ?? '-');
        if ($student->guardian_name) {
            $addDataRow('Nama Wali Siswa', $student->guardian_name, 'Hubungan / No. HP Wali', ($student->guardian_relation ?? 'Wali') . ' / ' . ($student->guardian_phone ?? '-'));
        }
        $addDataRow('Kontak Darurat (Nama)', ($student->emergency_contact_name ?? '-') . ' (' . ($student->emergency_contact_relation ?? 'Keluarga') . ')', 'No. HP Kontak Darurat', $student->emergency_contact_phone ?? '-');

        // 5. FISIK & REKAM MEDIS
        $row++;
        $addSectionHeader('5. FISIK, KESEHATAN & REKAM MEDIS UKS', 'FFD97706');
        $addDataRow('Tinggi Badan (TB)', $student->height ? $student->height . ' cm' : '-', 'Berat Badan (BB)', $student->weight ? $student->weight . ' kg' : '-');
        $addDataRow('Golongan Darah', $student->blood_type ?? '-', 'Ciri Fisik', 'Kulit: ' . ($student->skin_color ?? '-') . ', Rambut: ' . ($student->hair_type ?? '-'));
        $addDataRow('Riwayat Penyakit Berat', $student->severe_disease_history ?? 'Tidak Ada', 'Riwayat Alergi', $student->allergy_history ?? 'Tidak Ada');

        // 6. ASAL SEKOLAH & MINAT
        $row++;
        $addSectionHeader('6. ASAL SEKOLAH & MINAT BAKAT', 'FF7C3AED');
        $addDataRow('Sekolah Asal (SD/MI)', $student->previous_school ?? '-', 'NPSN & Nilai Rata-rata', ($student->previous_school_npsn ?? '-') . ' & ' . ($student->previous_school_score ?? '-'));
        $addDataRow('No. Seri Ijazah/SKL SD', $student->diploma_number ?? '-', 'Hobi & Cita-cita', ($student->student_hobby ?? '-') . ' & ' . ($student->student_aspiration ?? '-'));

        // Signatures
        $signRow = $row + 2;
        $sheet->mergeCells("A{$signRow}:B{$signRow}");
        $sheet->setCellValue("A{$signRow}", "Mengetahui,");
        $sheet->setCellValue("A" . ($signRow + 1), "Orang Tua / Wali Siswa");
        $sheet->setCellValue("A" . ($signRow + 4), "( " . ($student->father_name ?? ($student->mother_name ?? ($student->guardian_name ?? '..................................'))) . " )");
        $sheet->setCellValue("A" . ($signRow + 5), "Orang Tua / Wali");

        $sheet->mergeCells("C{$signRow}:D{$signRow}");
        $sheet->setCellValue("C{$signRow}", "Malang, " . \Carbon\Carbon::now()->translatedFormat('d F Y'));
        $sheet->setCellValue("C" . ($signRow + 1), "Kepala Sekolah " . $schoolName);
        $sheet->setCellValue("C" . ($signRow + 4), "( " . ($principalName ?? 'Kepala Sekolah') . " )");
        $sheet->setCellValue("C" . ($signRow + 5), "NIY/NIP: " . ($principalNiy ?? '-'));

        $sheet->getStyle("A{$signRow}:D" . ($signRow + 5))->getFont()->setSize(9);
        $sheet->getStyle("A" . ($signRow + 1))->getFont()->setBold(true);
        $sheet->getStyle("A" . ($signRow + 4))->getFont()->setBold(true);
        $sheet->getStyle("C" . ($signRow + 1))->getFont()->setBold(true);
        $sheet->getStyle("C" . ($signRow + 4))->getFont()->setBold(true);
        $sheet->getStyle("A{$signRow}:D" . ($signRow + 5))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Column Dimensions
        $sheet->getColumnDimension('A')->setWidth(26);
        $sheet->getColumnDimension('B')->setWidth(38);
        $sheet->getColumnDimension('C')->setWidth(26);
        $sheet->getColumnDimension('D')->setWidth(38);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Dossier-Siswa-' . \Illuminate\Support\Str::slug($student->full_name) . '-' . ($student->nis ?? $student->id) . '.xlsx';

        $response = response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);

        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_token', $request->query('download_token'), 1, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Show single student detail (View / JSON) with full profile & lifecycle history.
     */
    public function show($id, ?Request $request = null): View|JsonResponse
    {
        $student = Student::with([
            'classroom.classLevel', 
            'classroom.homeroomTeacher', 
            'academicYear', 
            'spmbCandidate',
            'gpkTeacher',
            'classroomHistories.classroom.classLevel',
            'classroomHistories.classroom.homeroomTeacher',
            'classroomHistories.academicYear'
        ])->findOrFail($id);

        $req = $request ?: request();
        if ($req && ($req->wantsJson() || $req->ajax())) {
            // Hitung kelengkapan data (Completeness %)
            $requiredFields = [
                'nis', 'nik', 'full_name', 'gender', 'birth_place', 'birth_date', 
                'religion', 'address', 'father_name', 'mother_name', 'parent_phone',
                'no_kk', 'birth_certificate_no', 'blood_type'
            ];
            $filledCount = 0;
            foreach ($requiredFields as $field) {
                if (!empty($student->$field)) {
                    $filledCount++;
                }
            }
            $completenessPercent = round(($filledCount / count($requiredFields)) * 100);

            return response()->json([
                'success' => true,
                'student' => $student->load(['gpkTeacher', 'classroom.classLevel', 'academicYear']),
                'completeness_percent' => $completenessPercent,
                'formatted_gender' => $student->formatted_gender,
                'age' => $student->age,
                'whatsapp_url' => $student->whatsapp_url,
                'classroom_histories' => $student->classroomHistories()->with(['academicYear', 'classroom.classLevel', 'classroom.homeroomTeacher'])->get(),
            ]);
        }

        return mobile_view('admin.students.show', compact('student'));
    }

    /**
     * Show the standalone page for creating a new student.
     */
    public function create(Request $request): View
    {
        $activeAcademicYear = AcademicYear::where('is_active', true)->first();
        $classLevels = ClassLevel::orderBy('order', 'asc')->get();
        $classrooms = Classroom::with('classLevel')->where('is_active', true)->get();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get()->unique('name');
        $teachers = Employee::whereIn('status', ['Active', 'aktif', 'active', 'Aktif'])->orderBy('name')->get();
        $student = new Student();

        // SPMB candidate prefill if query parameter spmb_candidate_id is provided
        if ($request->filled('spmb_candidate_id')) {
            $candidate = \App\Models\SpmbCandidate::find($request->spmb_candidate_id);
            if ($candidate) {
                $student->fill([
                    'nisn' => $candidate->nisn,
                    'nik' => $candidate->nik,
                    'no_kk' => $candidate->no_kk,
                    'full_name' => $candidate->full_name,
                    'nickname' => $candidate->nickname,
                    'gender' => in_array(strtolower((string)$candidate->gender), ['female', 'p', 'perempuan']) ? 'P' : 'L',
                    'birth_place' => $candidate->birth_place,
                    'birth_date' => $candidate->birth_date,
                    'religion' => $candidate->religion ?: 'Islam',
                    'address' => $candidate->address,
                    'rt' => $candidate->rt,
                    'rw' => $candidate->rw,
                    'village' => $candidate->village,
                    'district' => $candidate->district,
                    'city' => $candidate->city,
                    'province' => $candidate->province,
                    'postal_code' => $candidate->postal_code,
                    'child_number' => $candidate->child_number,
                    'siblings_count' => $candidate->siblings_count,
                    'blood_type' => $candidate->blood_type,
                    'weight' => $candidate->weight,
                    'height' => $candidate->height,
                    'previous_school' => $candidate->previous_school,
                    'previous_school_address' => $candidate->previous_school_address,
                    'father_name' => $candidate->father_name,
                    'father_nik' => $candidate->father_nik,
                    'father_phone' => $candidate->father_phone,
                    'father_job' => $candidate->father_job,
                    'father_education' => $candidate->father_education,
                    'mother_name' => $candidate->mother_name,
                    'mother_nik' => $candidate->mother_nik,
                    'mother_phone' => $candidate->mother_phone,
                    'mother_job' => $candidate->mother_job,
                    'mother_education' => $candidate->mother_education,
                    'guardian_name' => $candidate->guardian_name,
                    'guardian_phone' => $candidate->guardian_phone,
                    'parent_phone' => $candidate->parent_phone ?: ($candidate->father_phone ?: $candidate->mother_phone),
                    'parent_email' => $candidate->parent_email,
                    'student_photo_url' => $candidate->student_photo_url,
                    'student_type' => $candidate->student_type ?? 'REGULER',
                    'special_needs_type' => $candidate->special_needs_type,
                    'spmb_candidate_id' => $candidate->id,
                    'status' => 'aktif',
                    'notes' => "Data calon murid diimpor dari SPMB (" . ($candidate->registration_number ?? $candidate->id) . ")",
                ]);
            }
        }

        return mobile_view('admin.students.create', compact('student', 'classrooms', 'classLevels', 'academicYears', 'activeAcademicYear', 'teachers'));
    }

    /**
     * Show the standalone page for editing the specified student.
     */
    public function edit($id): View
    {
        $student = Student::with(['classroom.classLevel', 'academicYear', 'gpkTeacher'])->findOrFail($id);
        $activeAcademicYear = AcademicYear::where('is_active', true)->first();
        $classLevels = ClassLevel::orderBy('order', 'asc')->get();
        $classrooms = Classroom::with('classLevel')->where('is_active', true)->get();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get()->unique('name');
        $teachers = Employee::whereIn('status', ['Active', 'aktif', 'active', 'Aktif'])->orderBy('name')->get();

        return mobile_view('admin.students.edit', compact('student', 'classrooms', 'classLevels', 'academicYears', 'activeAcademicYear', 'teachers'));
    }

    /**
     * Sanitize legacy placeholder values ("-", "N/A", "0000-00-00", etc.) before student validation.
     */
    private function sanitizeStudentRequestInputs(Request $request): void
    {
        $placeholders = ['', '-', '--', '---', 'n/a', 'na', 'tidak ada', 'kosong', 'none', 'null', 'nil', 'belum ada', '0000-00-00'];
        $dateFields = ['birth_date', 'father_birth_date', 'mother_birth_date', 'guardian_birth_date', 'enrolled_date'];
        $intFields = ['child_number', 'siblings_count', 'step_siblings_count', 'adoptive_siblings_count', 'travel_time_minutes'];
        $emailFields = ['father_email', 'mother_email', 'guardian_email', 'parent_email'];

        $overrides = [];
        foreach (array_merge($dateFields, $intFields, $emailFields) as $field) {
            if (! $request->has($field)) {
                continue;
            }
            $raw = $request->input($field);
            if ($raw === null || is_array($raw)) {
                continue;
            }
            $trimmed = trim((string) $raw);
            $lower = mb_strtolower($trimmed);

            if (in_array($lower, $placeholders, true)) {
                $overrides[$field] = null;
                continue;
            }

            if (in_array($field, $intFields, true) && ! is_numeric($trimmed)) {
                $overrides[$field] = null;
            } elseif (in_array($field, $dateFields, true)) {
                try {
                    \Carbon\Carbon::parse($trimmed);
                } catch (\Throwable) {
                    $overrides[$field] = null;
                }
            } elseif (in_array($field, $emailFields, true)) {
                $compact = preg_replace('/\s+/', '', $trimmed);
                if (filter_var($compact, FILTER_VALIDATE_EMAIL)) {
                    $overrides[$field] = $compact;
                }
            }
        }

        if ($overrides !== []) {
            $request->merge($overrides);
        }
    }

    /**
     * Allow unchanged legacy non-email parent notes on update while still validating edited emails.
     */
    private function emailRuleForStudent(Request $request, ?Student $student, string $field): string
    {
        if (! $student) {
            return 'nullable|email|max:100';
        }

        $submitted = trim((string) $request->input($field, ''));
        $existing = trim((string) ($student->{$field} ?? ''));
        if ($submitted !== '' && $submitted === $existing && ! filter_var($existing, FILTER_VALIDATE_EMAIL)) {
            return 'nullable|string|max:100';
        }

        return 'nullable|email|max:100';
    }

    /**
     * Store a newly created student in storage (All 7 categories).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $student = null;
        $this->sanitizeStudentRequestInputs($request);

        $validated = $request->validate([
            // 1. Identitas & Legalitas
            'nis' => 'required|string|max:50|unique:students,nis',
            'nisn' => 'nullable|string|max:50',
            'nik' => 'nullable|string|max:50',
            'no_kk' => 'nullable|string|max:50',
            'birth_certificate_no' => 'nullable|string|max:100',
            'citizenship' => 'nullable|string|max:100',
            'full_name' => 'required|string|max:255',
            'nickname' => 'nullable|string|max:100',
            'gender' => 'required|string|in:L,P,Laki-laki,Perempuan',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'religion' => 'nullable|string|max:50',
            
            // 2. Inklusi & Kekhususan
            'student_type' => 'nullable|string|max:100',
            'special_needs_type' => 'nullable|string|max:255',
            'special_needs_notes' => 'nullable|string',
            'gpk_employee_id' => 'nullable|exists:employees,id',

            // 3. Alamat & Domisili
            'address' => 'nullable|string',
            'dusun' => 'nullable|string|max:100',
            'rt' => 'nullable|string|max:20',
            'rw' => 'nullable|string|max:20',
            'village' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'district_category' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'residence_status' => 'nullable|string|max:100',
            'living_with' => 'nullable|string|max:255',
            'distance_to_school' => 'nullable|string|max:100',
            'transportation' => 'nullable|string|max:255',
            'travel_time_minutes' => 'nullable|integer',
            'home_phone' => 'nullable|string|max:50',

            // Kontak Darurat
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:100',
            'emergency_contact_relation' => 'nullable|string|max:150',

            // 4. Keluarga & Saudara
            'child_number' => 'nullable|integer',
            'siblings_count' => 'nullable|integer',
            'step_siblings_count' => 'nullable|integer',
            'adoptive_siblings_count' => 'nullable|integer',
            'home_language' => 'nullable|string|max:100',
            'ethnic_group' => 'nullable|string|max:100',

            // 5. Kesehatan & UKS
            'weight' => 'nullable|string|max:20',
            'height' => 'nullable|string|max:20',
            'blood_type' => 'nullable|string|max:10',
            'skin_color' => 'nullable|string|max:50',
            'hair_type' => 'nullable|string|max:50',
            'hair_color' => 'nullable|string|max:50',
            'severe_disease_history' => 'nullable|string',
            'frequent_disease' => 'nullable|string',

            // 6. Orang Tua & Wali
            'father_title_prefix' => 'nullable|string|max:50',
            'father_name' => 'nullable|string|max:255',
            'father_title_suffix' => 'nullable|string|max:50',
            'father_nik' => 'nullable|string|max:50',
            'father_birth_place' => 'nullable|string|max:100',
            'father_birth_date' => 'nullable|date',
            'father_religion' => 'nullable|string|max:50',
            'father_phone' => 'nullable|string|max:50',
            'father_education' => 'nullable|string|max:100',
            'father_job' => 'nullable|string|max:100',
            'father_company' => 'nullable|string|max:255',
            'father_company_address' => 'nullable|string',
            'father_company_phone' => 'nullable|string|max:50',
            'father_income' => 'nullable|string|max:100',
            'father_email' => $this->emailRuleForStudent($request, $student, 'father_email'),
            'father_address' => 'nullable|string',
            'father_social_media' => 'nullable|string|max:255',

            'mother_title_prefix' => 'nullable|string|max:50',
            'mother_name' => 'nullable|string|max:255',
            'mother_title_suffix' => 'nullable|string|max:50',
            'mother_nik' => 'nullable|string|max:50',
            'mother_birth_place' => 'nullable|string|max:100',
            'mother_birth_date' => 'nullable|date',
            'mother_religion' => 'nullable|string|max:50',
            'mother_phone' => 'nullable|string|max:50',
            'mother_education' => 'nullable|string|max:100',
            'mother_job' => 'nullable|string|max:100',
            'mother_company' => 'nullable|string|max:255',
            'mother_company_address' => 'nullable|string',
            'mother_company_phone' => 'nullable|string|max:50',
            'mother_income' => 'nullable|string|max:100',
            'mother_email' => $this->emailRuleForStudent($request, $student, 'mother_email'),
            'mother_address' => 'nullable|string',
            'mother_social_media' => 'nullable|string|max:255',

            'guardian_title_prefix' => 'nullable|string|max:50',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_title_suffix' => 'nullable|string|max:50',
            'guardian_nik' => 'nullable|string|max:50',
            'guardian_relation' => 'nullable|string|max:100',
            'is_accompanied_by_guardian' => 'nullable|boolean',
            'guardian_birth_place' => 'nullable|string|max:100',
            'guardian_birth_date' => 'nullable|date',
            'guardian_religion' => 'nullable|string|max:50',
            'guardian_phone' => 'nullable|string|max:50',
            'guardian_education' => 'nullable|string|max:100',
            'guardian_job' => 'nullable|string|max:100',
            'guardian_company' => 'nullable|string|max:255',
            'guardian_company_address' => 'nullable|string',
            'guardian_company_phone' => 'nullable|string|max:50',
            'guardian_income' => 'nullable|string|max:100',
            'guardian_email' => $this->emailRuleForStudent($request, $student, 'guardian_email'),
            'guardian_social_media' => 'nullable|string|max:255',
            'guardian_address' => 'nullable|string',

            'parent_phone' => 'nullable|string|max:50',
            'parent_email' => $this->emailRuleForStudent($request, $student, 'parent_email'),

            // 7. Cita-cita, Hobi, Harapan & Pesan Ortu
            'student_hobby' => 'nullable|string',
            'student_aspiration' => 'nullable|string',
            'parent_aspiration' => 'nullable|string',
            'planned_school_after' => 'nullable|string',
            'parent_message' => 'nullable|string',
            'parent_suggestion' => 'nullable|string',

            // 8. Riwayat Asal Sekolah & Dokumen
            'previous_school' => 'nullable|string|max:255',
            'origin_category' => 'nullable|string|max:100',
            'previous_school_address' => 'nullable|string',
            'sttb_number_date' => 'nullable|string|max:255',
            'diploma_number' => 'nullable|string|max:100',
            'checklist_documents' => 'nullable|array',
            'student_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'document_files' => 'nullable|array',
            'document_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'documents' => 'nullable|array',

            // 9. Hybrid JSON Fields
            'family_data' => 'nullable|array',
            'health_habits' => 'nullable|array',
            'development_psychology' => 'nullable|array',

            // Penempatan Kelas & Status
            'classroom_id' => 'nullable|exists:classrooms,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'status' => 'required|string|in:aktif,lulus,mutasi,keluar,nonaktif',
            'enrolled_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $validated['classroom_id'] = !empty($validated['classroom_id']) ? $validated['classroom_id'] : null;

        if (empty($validated['academic_year_id'])) {
            if (!empty($validated['classroom_id'])) {
                $classroom = Classroom::find($validated['classroom_id']);
                $validated['academic_year_id'] = $classroom?->academic_year_id;
            }
            
            if (empty($validated['academic_year_id'])) {
                $activeAY = AcademicYear::where('is_active', true)->first();
                $validated['academic_year_id'] = $activeAY ? $activeAY->id : null;
            }
        }

        if (array_key_exists('enrolled_date', $validated) && empty($validated['enrolled_date'])) {
            $validated['enrolled_date'] = null;
        }

        // WhatsApp / Parent Phone fallback
        if (empty($validated['parent_phone'])) {
            $validated['parent_phone'] = $validated['father_phone'] ?? ($validated['mother_phone'] ?? ($validated['guardian_phone'] ?? null));
        }

        // Reset GPK & detail kebutuhan khusus jika tipe siswa reguler
        $this->normalizeStudentTypeFields($validated);

        if ($request->hasFile('student_photo')) {
            $optimizer = app(\App\Services\FileOptimizerService::class);
            $validated['student_photo_url'] = $optimizer->optimizeAndStore(
                $request->file('student_photo'),
                'students/photos'
            );
            unset($validated['student_photo']);
            $this->mirrorMediaToParentPortal($validated['student_photo_url']);
        }

        if ($request->hasFile('document_files')) {
            $optimizer = app(\App\Services\FileOptimizerService::class);
            $existingDocs = $validated['documents'] ?? [];
            foreach ($request->file('document_files') as $docKey => $file) {
                if ($file && $file->isValid()) {
                    $existingDocs[$docKey] = $optimizer->optimizeAndStore(
                        $file,
                        'students/documents/' . $docKey
                    );
                }
            }
            $validated['documents'] = $existingDocs;
        }

        $student = Student::create($validated);

        // Catat riwayat kelas awal (Lifecycle History)
        if ($student->classroom_id && $student->academic_year_id) {
            $currentClassroom = Classroom::with(['classLevel', 'homeroomTeacher'])->find($student->classroom_id);
            $gpkTeacher = $student->gpkTeacher;

            \App\Models\StudentClassroomHistory::firstOrCreate([
                'student_id' => $student->id,
                'academic_year_id' => $student->academic_year_id,
            ], [
                'classroom_id' => $student->classroom_id,
                'grade_level' => $currentClassroom?->classLevel?->name ?? ($currentClassroom?->classLevel?->order ? 'Kelas ' . $currentClassroom->classLevel->order : substr($currentClassroom?->name ?? '', 0, 1)),
                'classroom_name' => $currentClassroom?->name,
                'homeroom_teacher_name' => $currentClassroom?->homeroomTeacher?->name,
                'gpk_teacher_name' => $gpkTeacher?->name,
                'status' => 'aktif',
                'start_date' => $student->enrolled_date ?: now()->toDateString(),
                'notes' => 'Pendaftaran / Penempatan Rombel Awal',
            ]);
        }

        $this->syncStudentToParentPortal($student);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Data siswa {$student->full_name} berhasil ditambahkan.",
                'student' => $student->load('gpkTeacher'),
                'student_id' => $student->id,
                'redirect_url' => route('students.show', $student->id),
            ]);
        }

        return redirect()->route('students.show', $student->id)
            ->with('success', "Data siswa {$student->full_name} berhasil ditambahkan.");
    }

    /**
     * Update student details (All 7 categories).
     */
    public function update(Request $request, $id): JsonResponse|RedirectResponse
    {
        $student = Student::findOrFail($id);
        $this->sanitizeStudentRequestInputs($request);

        $validated = $request->validate([
            // 1. Identitas & Legalitas
            'nis' => 'required|string|max:50|unique:students,nis,' . $student->id,
            'nisn' => 'nullable|string|max:50',
            'nik' => 'nullable|string|max:50',
            'no_kk' => 'nullable|string|max:50',
            'birth_certificate_no' => 'nullable|string|max:100',
            'citizenship' => 'nullable|string|max:100',
            'full_name' => 'required|string|max:255',
            'nickname' => 'nullable|string|max:100',
            'gender' => 'required|string|in:L,P,Laki-laki,Perempuan',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'religion' => 'nullable|string|max:50',
            
            // 2. Inklusi & Kekhususan
            'student_type' => 'nullable|string|max:100',
            'special_needs_type' => 'nullable|string|max:255',
            'special_needs_notes' => 'nullable|string',
            'gpk_employee_id' => 'nullable|exists:employees,id',

            // 3. Alamat & Domisili
            'address' => 'nullable|string',
            'dusun' => 'nullable|string|max:100',
            'rt' => 'nullable|string|max:20',
            'rw' => 'nullable|string|max:20',
            'village' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'district_category' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'residence_status' => 'nullable|string|max:100',
            'living_with' => 'nullable|string|max:255',
            'distance_to_school' => 'nullable|string|max:100',
            'transportation' => 'nullable|string|max:255',
            'travel_time_minutes' => 'nullable|integer',
            'home_phone' => 'nullable|string|max:50',

            // Kontak Darurat
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:100',
            'emergency_contact_relation' => 'nullable|string|max:150',

            // 4. Keluarga & Saudara
            'child_number' => 'nullable|integer',
            'siblings_count' => 'nullable|integer',
            'step_siblings_count' => 'nullable|integer',
            'adoptive_siblings_count' => 'nullable|integer',
            'home_language' => 'nullable|string|max:100',
            'ethnic_group' => 'nullable|string|max:100',

            // 5. Kesehatan & UKS
            'weight' => 'nullable|string|max:20',
            'height' => 'nullable|string|max:20',
            'blood_type' => 'nullable|string|max:10',
            'skin_color' => 'nullable|string|max:50',
            'hair_type' => 'nullable|string|max:50',
            'hair_color' => 'nullable|string|max:50',
            'severe_disease_history' => 'nullable|string',
            'frequent_disease' => 'nullable|string',

            // 6. Orang Tua & Wali
            'father_title_prefix' => 'nullable|string|max:50',
            'father_name' => 'nullable|string|max:255',
            'father_title_suffix' => 'nullable|string|max:50',
            'father_nik' => 'nullable|string|max:50',
            'father_birth_place' => 'nullable|string|max:100',
            'father_birth_date' => 'nullable|date',
            'father_religion' => 'nullable|string|max:50',
            'father_phone' => 'nullable|string|max:50',
            'father_education' => 'nullable|string|max:100',
            'father_job' => 'nullable|string|max:100',
            'father_company' => 'nullable|string|max:255',
            'father_company_address' => 'nullable|string',
            'father_company_phone' => 'nullable|string|max:50',
            'father_income' => 'nullable|string|max:100',
            'father_email' => $this->emailRuleForStudent($request, $student, 'father_email'),
            'father_address' => 'nullable|string',
            'father_social_media' => 'nullable|string|max:255',

            'mother_title_prefix' => 'nullable|string|max:50',
            'mother_name' => 'nullable|string|max:255',
            'mother_title_suffix' => 'nullable|string|max:50',
            'mother_nik' => 'nullable|string|max:50',
            'mother_birth_place' => 'nullable|string|max:100',
            'mother_birth_date' => 'nullable|date',
            'mother_religion' => 'nullable|string|max:50',
            'mother_phone' => 'nullable|string|max:50',
            'mother_education' => 'nullable|string|max:100',
            'mother_job' => 'nullable|string|max:100',
            'mother_company' => 'nullable|string|max:255',
            'mother_company_address' => 'nullable|string',
            'mother_company_phone' => 'nullable|string|max:50',
            'mother_income' => 'nullable|string|max:100',
            'mother_email' => $this->emailRuleForStudent($request, $student, 'mother_email'),
            'mother_address' => 'nullable|string',
            'mother_social_media' => 'nullable|string|max:255',

            'guardian_title_prefix' => 'nullable|string|max:50',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_title_suffix' => 'nullable|string|max:50',
            'guardian_nik' => 'nullable|string|max:50',
            'guardian_relation' => 'nullable|string|max:100',
            'is_accompanied_by_guardian' => 'nullable|boolean',
            'guardian_birth_place' => 'nullable|string|max:100',
            'guardian_birth_date' => 'nullable|date',
            'guardian_religion' => 'nullable|string|max:50',
            'guardian_phone' => 'nullable|string|max:50',
            'guardian_education' => 'nullable|string|max:100',
            'guardian_job' => 'nullable|string|max:100',
            'guardian_company' => 'nullable|string|max:255',
            'guardian_company_address' => 'nullable|string',
            'guardian_company_phone' => 'nullable|string|max:50',
            'guardian_income' => 'nullable|string|max:100',
            'guardian_email' => $this->emailRuleForStudent($request, $student, 'guardian_email'),
            'guardian_social_media' => 'nullable|string|max:255',
            'guardian_address' => 'nullable|string',

            'parent_phone' => 'nullable|string|max:50',
            'parent_email' => $this->emailRuleForStudent($request, $student, 'parent_email'),

            // 7. Cita-cita, Hobi, Harapan & Pesan Ortu
            'student_hobby' => 'nullable|string',
            'student_aspiration' => 'nullable|string',
            'parent_aspiration' => 'nullable|string',
            'planned_school_after' => 'nullable|string',
            'parent_message' => 'nullable|string',
            'parent_suggestion' => 'nullable|string',

            // 8. Riwayat Asal Sekolah & Dokumen
            'previous_school' => 'nullable|string|max:255',
            'origin_category' => 'nullable|string|max:100',
            'previous_school_address' => 'nullable|string',
            'sttb_number_date' => 'nullable|string|max:255',
            'diploma_number' => 'nullable|string|max:100',
            'checklist_documents' => 'nullable|array',
            'student_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'document_files' => 'nullable|array',
            'document_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'documents' => 'nullable|array',

            // 9. Hybrid JSON Fields
            'family_data' => 'nullable|array',
            'health_habits' => 'nullable|array',
            'development_psychology' => 'nullable|array',

            // Penempatan Kelas & Status
            'classroom_id' => 'nullable|exists:classrooms,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'status' => 'required|string|in:aktif,lulus,mutasi,keluar,nonaktif',
            'enrolled_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'student_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'document_files' => 'nullable|array',
            'document_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'documents' => 'nullable|array',
        ]);

        $validated['classroom_id'] = !empty($validated['classroom_id']) ? $validated['classroom_id'] : null;

        if (array_key_exists('enrolled_date', $validated) && empty($validated['enrolled_date'])) {
            $validated['enrolled_date'] = null;
        }

        // WhatsApp / Parent Phone fallback
        if (empty($validated['parent_phone'])) {
            $validated['parent_phone'] = $validated['father_phone'] ?? ($validated['mother_phone'] ?? ($validated['guardian_phone'] ?? null));
        }

        // Reset GPK & detail kebutuhan khusus jika tipe siswa reguler
        $this->normalizeStudentTypeFields($validated);

        if ($request->hasFile('student_photo')) {
            $optimizer = app(\App\Services\FileOptimizerService::class);
            $validated['student_photo_url'] = $optimizer->optimizeAndStore(
                $request->file('student_photo'),
                'students/photos'
            );
            unset($validated['student_photo']);
            $this->mirrorMediaToParentPortal($validated['student_photo_url']);
        }

        if ($request->hasFile('document_files')) {
            $optimizer = app(\App\Services\FileOptimizerService::class);
            $existingDocs = is_array($student->documents) ? $student->documents : [];
            foreach ($request->file('document_files') as $docKey => $file) {
                if ($file && $file->isValid()) {
                    $existingDocs[$docKey] = $optimizer->optimizeAndStore(
                        $file,
                        'students/documents/' . $docKey
                    );
                }
            }
            $validated['documents'] = $existingDocs;
        }

        $student->update($validated);

        // Update / create history record for current academic year & classroom with snapshots
        if ($student->classroom_id && $student->academic_year_id) {
            $currentClassroom = Classroom::with(['classLevel', 'homeroomTeacher'])->find($student->classroom_id);
            $gpkTeacher = $student->gpkTeacher;

            \App\Models\StudentClassroomHistory::updateOrCreate([
                'student_id' => $student->id,
                'academic_year_id' => $student->academic_year_id,
            ], [
                'classroom_id' => $student->classroom_id,
                'grade_level' => $currentClassroom?->classLevel?->name ?? ($currentClassroom?->classLevel?->order ? 'Kelas ' . $currentClassroom->classLevel->order : substr($currentClassroom?->name ?? '', 0, 1)),
                'classroom_name' => $currentClassroom?->name,
                'homeroom_teacher_name' => $currentClassroom?->homeroomTeacher?->name,
                'gpk_teacher_name' => $gpkTeacher?->name,
                'status' => $student->status === 'lulus' ? 'lulus' : ($student->status === 'mutasi' ? 'mutasi_keluar' : 'aktif'),
            ]);
        }

        // Sinkronisasi 2-arah ke Portal Wali Murid (sans_parent)
        $this->syncStudentToParentPortal($student);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Data siswa {$student->full_name} berhasil diperbarui.",
                'student' => $student,
                'student_id' => $student->id,
                'redirect_url' => route('students.show', $student->id),
            ]);
        }

        return redirect()->route('students.show', $student->id)
            ->with('success', "Data siswa {$student->full_name} berhasil diperbarui.");
    }

    /**
     * Normalize student_type and clear GPK / special-needs fields when switching to REGULER.
     */
    private function normalizeStudentTypeFields(array &$validated): void
    {
        if (!array_key_exists('student_type', $validated)) {
            return;
        }

        $type = strtoupper(trim((string) ($validated['student_type'] ?? '')));
        if (str_contains($type, 'PDBK') || str_contains($type, 'MBK') || str_contains($type, 'ABK') || str_contains($type, 'KHUSUS') || str_contains($type, 'INKLUSI')) {
            $validated['student_type'] = 'PDBK';
            return;
        }

        $validated['student_type'] = 'REGULER';
        $validated['gpk_employee_id'] = null;
        $validated['special_needs_type'] = null;
        $validated['special_needs_notes'] = null;
    }

    /**
     * Salin file foto siswa yang diunggah di SIM Unit ke storage Portal Wali Murid (sans-parent).
     */
    private function mirrorMediaToParentPortal(?string $mediaUrl): void
    {
        if (empty($mediaUrl) || filter_var($mediaUrl, FILTER_VALIDATE_URL)) {
            return;
        }

        try {
            $rel = ltrim((string) preg_replace('#^/?storage/#', '', ltrim($mediaUrl, '/')), '/');
            if ($rel === '' || str_contains($rel, '..')) {
                return;
            }

            $src = storage_path('app/public/' . $rel);
            $destRoot = base_path('../sans-parent/storage/app/public');
            if (! is_file($src) || ! is_dir($destRoot)) {
                return;
            }

            $dest = $destRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (! is_dir(dirname($dest))) {
                @mkdir(dirname($dest), 0775, true);
            }
            @copy($src, $dest);
        } catch (\Throwable) {
        }
    }

    /**
     * Sinkronisasi 2-arah biodata, rombel (kode + nama), foto, dan status siswa ke Portal Wali Murid (sans_parent).
     */
    private function syncStudentToParentPortal(Student $student): void
    {
        try {
            if (empty($student->nis)) {
                return;
            }

            $classroom = $student->classroom_id ? Classroom::find($student->classroom_id) : null;
            $rawStatus = strtolower(trim((string) $student->status));
            $normalizedStatus = match (true) {
                in_array($rawStatus, ['lulus', 'graduated', 'alumni'], true) => 'graduated',
                in_array($rawStatus, ['mutasi', 'mutasi_keluar', 'keluar', 'drop_out', 'nonaktif', 'non_aktif'], true) => 'moved',
                default => 'active',
            };

            $photoRaw = $student->student_photo_url ?? ($student->photo_url ?? null);
            $normalizedPhoto = null;
            if (! empty($photoRaw)) {
                $normalizedPhoto = filter_var($photoRaw, FILTER_VALIDATE_URL)
                    ? $photoRaw
                    : ('/storage/' . ltrim((string) preg_replace('#^/?storage/#', '', ltrim((string) $photoRaw, '/')), '/'));
                $this->mirrorMediaToParentPortal($normalizedPhoto);
            }

            $syncPayload = array_filter([
                'name' => $student->full_name,
                'nickname' => $student->nickname,
                'nisn' => $student->nisn,
                'nik' => $student->nik,
                'no_kk' => $student->no_kk,
                'gender' => in_array($student->gender, ['L', 'Laki-laki', 'Male']) ? 'L' : 'P',
                'birth_date' => $student->birth_date,
                'birth_place' => $student->birth_place,
                'status' => $normalizedStatus,
                'classroom' => $classroom?->full_name ?: $classroom?->name,
                'academic_year' => $student->academic_year_id
                    ? \Illuminate\Support\Facades\DB::table('academic_years')->where('id', $student->academic_year_id)->value('name')
                    : null,
                'graduation_year' => $student->graduation_year,
                'diploma_number' => $student->diploma_number,
                'continued_school' => $student->continued_school,
                'parent_name' => $student->father_name ?: ($student->mother_name ?: $student->guardian_name),
                'parent_phone' => $student->parent_phone ?: ($student->father_phone ?: $student->mother_phone),
                'photo_url' => $normalizedPhoto,
                'graduated_at' => $normalizedStatus === 'graduated' ? ($student->updated_at ?? now()) : null,
                'updated_at' => now(),
            ], fn($val, $key) => $val !== null || ($key === 'graduated_at' && $normalizedStatus === 'active'), ARRAY_FILTER_USE_BOTH);

            \Illuminate\Support\Facades\DB::connection('sans_parent')->table('students')
                ->where('unit', 'smp')
                ->where('nis', $student->nis)
                ->update($syncPayload);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Delete student.
     */
    public function destroy($id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $name = $student->full_name;

        // If linked to SPMB candidate, unlink it
        if ($student->spmb_candidate_id) {
            $candidate = \App\Models\SpmbCandidate::find($student->spmb_candidate_id);
            if ($candidate) {
                $candidate->is_enrolled = false;
                $candidate->enrolled_at = null;
                $candidate->student_id = null;
                $candidate->save();
            }
        }

        // Clean any linked classroom history
        \App\Models\StudentClassroomHistory::where('student_id', $student->id)->delete();

        $student->delete();

        return response()->json([
            'success' => true,
            'message' => "Data siswa {$name} berhasil dihapus.",
        ]);
    }

    /**
     * Download Excel template for Bulk Student Import.
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        
        // ==========================================
        // Sheet 1: Template Import Siswa
        // ==========================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        // Comprehensive Headers (All Categories + Ledger, UKS, Parents & Survey)
        $headers = [
            // 1. Identitas & Legalitas
            'NIS (Wajib)',
            'Nama Lengkap (Wajib)',
            'Nama Panggilan',
            'Jenis Kelamin (L/P)',
            'Tempat Lahir',
            'Tanggal Lahir (YYYY-MM-DD)',
            'NISN',
            'NIK Siswa',
            'No KK',
            'No Akta Kelahiran',
            'Agama',
            'Kewarganegaraan',

            // 2. Inklusi & Kebutuhan Khusus
            'Tipe Siswa (Reguler/PDBK)',
            'Jenis Kebutuhan Khusus',
            'Catatan Kebutuhan Khusus',

            // 3. Penempatan Rombel & Tapel
            'Kelas / Grade (e.g. 7A)',
            'Nama Kelas (e.g. Samudra Pasai)',
            'Tahun Pelajaran (e.g. 2026/2027)',
            'Tanggal Diterima (YYYY-MM-DD)',
            'Status Siswa (aktif/lulus/mutasi/keluar)',

            // 4. Alamat & Domisili
            'Alamat Rumah',
            'Dusun / Lingkungan',
            'RT',
            'RW',
            'Kelurahan / Desa',
            'Kecamatan',
            'Kategori Wilayah (Dalam Kota/Luar Kota)',
            'Kota / Kabupaten',
            'Provinsi',
            'Kode Pos',
            'Status Tempat Tinggal',
            'Tinggal Bersama',
            'Jarak ke Sekolah (km)',
            'Transportasi ke Sekolah',
            'Waktu Tempuh (menit)',
            'Telepon Rumah',

            // 5. Kontak Utama & Darurat
            'No WhatsApp Utama Ortu',
            'Email Utama Ortu',
            'Kontak Darurat (Nama)',
            'No Kontak Darurat',
            'Hubungan Kontak Darurat',

            // 6. Keluarga & Saudara
            'Anak Ke',
            'Jumlah Saudara Kandung',
            'Jumlah Saudara Tiri',
            'Jumlah Saudara Angkat',
            'Bahasa Sehari-hari',
            'Suku Bangsa',

            // 7. Kesehatan & Fisik (UKS)
            'Golongan Darah (A/B/AB/O)',
            'Tinggi Badan (cm)',
            'Berat Badan (kg)',
            'Warna Kulit',
            'Jenis Rambut',
            'Warna Rambut',
            'Riwayat Penyakit Berat',
            'Penyakit Sering Diderita',

            // 8. Data Ayah
            'Gelar Depan Ayah',
            'Nama Ayah',
            'Gelar Belakang Ayah',
            'NIK Ayah',
            'Tempat Lahir Ayah',
            'Tanggal Lahir Ayah (YYYY-MM-DD)',
            'Agama Ayah',
            'No HP Ayah',
            'Pendidikan Ayah',
            'Pekerjaan Ayah',
            'Instansi / Kantor Ayah',
            'Alamat Kantor Ayah',
            'Telp Kantor Ayah',
            'Penghasilan Ayah',
            'Email Ayah',
            'Alamat Rumah Ayah',
            'Media Sosial Ayah',

            // 9. Data Ibu
            'Gelar Depan Ibu',
            'Nama Ibu',
            'Gelar Belakang Ibu',
            'NIK Ibu',
            'Tempat Lahir Ibu',
            'Tanggal Lahir Ibu (YYYY-MM-DD)',
            'Agama Ibu',
            'No HP Ibu',
            'Pendidikan Ibu',
            'Pekerjaan Ibu',
            'Instansi / Kantor Ibu',
            'Alamat Kantor Ibu',
            'Telp Kantor Ibu',
            'Penghasilan Ibu',
            'Email Ibu',
            'Alamat Rumah Ibu',
            'Media Sosial Ibu',

            // 10. Data Wali
            'Gelar Depan Wali',
            'Nama Wali',
            'Gelar Belakang Wali',
            'NIK Wali',
            'Hubungan Wali',
            'Tempat Lahir Wali',
            'Tanggal Lahir Wali (YYYY-MM-DD)',
            'Agama Wali',
            'No HP Wali',
            'Pendidikan Wali',
            'Pekerjaan Wali',
            'Instansi / Kantor Wali',
            'Alamat Kantor Wali',
            'Telp Kantor Wali',
            'Penghasilan Wali',
            'Email Wali',
            'Media Sosial Wali',
            'Alamat Rumah Wali',

            // 11. Riwayat Asal Sekolah
            'Kategori Asal (SD/MI/Pindahan)',
            'Nama Asal Sekolah',
            'Alamat Asal Sekolah',
            'Nomor & Tanggal STTB',

            // 12. Harapan, Cita-cita & Catatan Ortu
            'Hobi Murid',
            'Cita-cita Murid',
            'Harapan / Cita-cita Orang Tua',
            'Rencana Sekolah Lanjutan (SMA/SMK)',
            'Pesan Orang Tua kepada Sekolah',
            'Saran Orang Tua kepada Sekolah',
            'Catatan Tambahan',
        ];

        // Sample Data Row (Carefully formatted strings to demonstrate correct data formats)
        $example = [
            // Identitas
            '26.SMP.001',
            'Ahmad Danial Pratama',
            'Danial',
            'L',
            'Malang',
            '2014-05-12',
            '0123456789',
            '3573010101140001',
            '3573010101140001',
            '12345/DIS/2014',
            'Islam',
            'WNI',

            // Inklusi
            'reguler',
            '',
            '',

            // Rombel & Tapel
            '7A',
            'Samudra Pasai',
            '2026/2027',
            '2026-07-15',
            'aktif',

            // Alamat
            'Jl. Soekarno Hatta No. 45, RT 02 RW 05',
            'Mojolangu Indah',
            '02',
            '05',
            'Mojolangu',
            'Lowokwaru',
            'Dalam Kota',
            'Kota Malang',
            'Jawa Timur',
            '65142',
            'Milik Sendiri',
            'Orangtua',
            '2.5 km',
            'Sepeda Motor',
            '15',
            '0341-412345',

            // Kontak Utama & Darurat
            '081234567890',
            'ortu.danial@gmail.com',
            'Budi Santoso',
            '081234567890',
            'Ayah Kandung',

            // Keluarga
            '1',
            '1',
            '0',
            '0',
            'Bahasa Indonesia',
            'Jawa',

            // UKS / Fisik
            'O',
            '148',
            '42',
            'Sawo Matang',
            'Lurus',
            'Hitam',
            'Tidak ada',
            'Flu / Batuk ringan',

            // Ayah
            'Ir.',
            'Budi Santoso',
            'S.T., M.T.',
            '3573010101780001',
            'Malang',
            '1978-03-20',
            'Islam',
            '081234567890',
            'S1 Teknik',
            'Karyawan Swasta',
            'PT. Telkom Indonesia',
            'Jl. Kayutangan No. 10 Malang',
            '0341-362222',
            'Rp 7.000.000 - Rp 10.000.000',
            'budi.santoso@gmail.com',
            'Jl. Soekarno Hatta No. 45 Malang',
            '@budisantoso',

            // Ibu
            'Hj.',
            'Siti Aminah',
            'S.Pd.',
            '3573010101820002',
            'Surabaya',
            '1982-08-14',
            'Islam',
            '081234567891',
            'S1 Pendidikan',
            'Guru',
            'SD Negeri 1 Malang',
            'Jl. Bandung No. 5 Malang',
            '0341-551234',
            'Rp 3.000.000 - Rp 5.000.000',
            'siti.aminah@gmail.com',
            'Jl. Soekarno Hatta No. 45 Malang',
            '@sitiaminah',

            // Wali
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',

            // Asal Sekolah
            'SD',
            'SD Anak Saleh Malang',
            'Jl. Candi Panggung No. 20, Malang',
            '012/SD-AS/2026',

            // Harapan & Catatan
            'Membaca & Robotik',
            'Insinyur Robotika',
            'Menjadi anak sholeh dan berprestasi di bidang teknologi',
            'SMA Negeri 1 Malang',
            'Mohon bimbingan dan pendampingan dari bapak/ibu guru',
            'Tingkatkan kegiatan ekstrakurikuler sains dan robotika',
            'Peserta didik baru tahun ajaran 2026/2027',
        ];

        // Put headers in row 1
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }

        // Put example in row 2 using TYPE_STRING (preserves leading zeros & prevents scientific notation)
        foreach ($example as $colIndex => $val) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValueExplicit($colLetter . '2', (string)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        // Header styling
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:' . $lastCol . '1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4F46E5'); // Premium Indigo

        // Auto-size all columns
        foreach (range(1, count($headers)) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // ==========================================
        // Sheet 2: Referensi Rombel & Tapel
        // ==========================================
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Rombel & Tapel');

        $refHeaders = ['No', 'Tingkat', 'Kelas / Grade', 'Nama Kelas (Julukan)', 'Nama Rombel Resmi', 'Tahun Pelajaran', 'Wali Kelas'];
        foreach ($refHeaders as $idx => $rh) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $refSheet->setCellValue($colLetter . '1', $rh);
        }
        $refSheet->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $refSheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF10B981'); // Emerald

        $classrooms = Classroom::with(['classLevel', 'academicYear', 'homeroomTeacher'])
            ->orderBy('academic_year_id', 'desc')
            ->orderBy('class_level_id')
            ->orderBy('code')
            ->get();

        $rowIdx = 2;
        foreach ($classrooms as $no => $cr) {
            $refSheet->setCellValue('A' . $rowIdx, $no + 1);
            $refSheet->setCellValue('B' . $rowIdx, $cr->classLevel?->name ?: '-');
            $refSheet->setCellValue('C' . $rowIdx, $cr->code ?: '-');
            $refSheet->setCellValue('D' . $rowIdx, $cr->name ?: '-');
            $refSheet->setCellValue('E' . $rowIdx, $cr->full_name ?: '-');
            $refSheet->setCellValue('F' . $rowIdx, $cr->academicYear?->name ?: '-');
            $refSheet->setCellValue('G' . $rowIdx, $cr->homeroomTeacher?->name ?: '-');
            $rowIdx++;
        }

        foreach (range(1, 7) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $refSheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // ==========================================
        // Sheet 3: Panduan Singkat
        // ==========================================
        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('Panduan Pengisian');
        $guideHeaders = ['Kolom / Data', 'Ketentuan Format & Nilai Valid', 'Contoh Pengisian'];
        foreach ($guideHeaders as $idx => $gh) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $guideSheet->setCellValue($colLetter . '1', $gh);
        }
        $guideSheet->getStyle('A1:C1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $guideSheet->getStyle('A1:C1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF0284C7'); // Sky Blue

        $guideData = [
            ['NIS', 'Nomor Induk Siswa (Wajib & Unik di sistem)', '26.SMP.001'],
            ['Nama Lengkap', 'Nama lengkap siswa sesuai akta kelahiran (Wajib)', 'Ahmad Danial Pratama'],
            ['Jenis Kelamin', 'Ketik "L" untuk Laki-laki atau "P" untuk Perempuan', 'L atau P'],
            ['Tanggal Lahir / Diterima', 'Format tanggal YYYY-MM-DD atau DD/MM/YYYY atau teks nama bulan', '2014-05-12 atau 12/05/2014'],
            ['Kelas / Grade & Nama Kelas', 'Sesuaikan dengan data di sheet "Referensi Rombel & Tapel"', 'Grade: 7A, Nama Kelas: Samudra Pasai'],
            ['Tahun Pelajaran', 'Format tahun ajaran sekolah (misal: 2026/2027)', '2026/2027'],
            ['Status Siswa', 'Pilihan: aktif, lulus, mutasi, keluar, nonaktif (default: aktif)', 'aktif'],
            ['Tipe Siswa', 'Pilihan: reguler, pdbk, atau inklusi', 'reguler atau pdbk'],
            ['Nomor Identitas (NIK/KK/NISN)', 'Disimpan sebagai teks sehingga angka 0 di depan tidak akan hilang', '3573010101140001'],
            ['No Telepon / WhatsApp', 'Nomor HP aktif untuk broadcast WhatsApp pengumuman sekolah', '081234567890'],
        ];

        foreach ($guideData as $gRow => $gVals) {
            $rNum = $gRow + 2;
            $guideSheet->setCellValue('A' . $rNum, $gVals[0]);
            $guideSheet->setCellValue('B' . $rNum, $gVals[1]);
            $guideSheet->setCellValue('C' . $rNum, $gVals[2]);
        }

        foreach (range(1, 3) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $guideSheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Set active sheet back to Sheet 1
        $spreadsheet->setActiveSheetIndex(0);

        if (request()->filled('download_token')) {
            setcookie('download_token', request()->query('download_token'), time() + 60, '/', '', false, false);
        }

        $writer = new Xlsx($spreadsheet);

        $response = response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Siswa_SMP_Lengkap.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);

        if (request()->filled('download_token')) {
            $response->headers->setCookie(cookie('download_token', request()->query('download_token'), 1, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Import students from Excel (Supports Official Template & Real TU Master Spreadsheets).
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
            'default_classroom_id' => 'nullable|exists:classrooms,id',
            'default_academic_year_id' => 'nullable|exists:academic_years,id',
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.'
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        // Optimized Reader for Speed and Large Datasets
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        // Jika file mengandung MASTER dan GF, jalankan sinkronisasi dual-sheet master otomatis
        if ($spreadsheet->sheetNameExists('MASTER') && $spreadsheet->sheetNameExists('GF')) {
            try {
                \Illuminate\Support\Facades\Artisan::call('students:import-database', ['file' => $path]);
                $count = Student::count();
                return redirect()->route('students.index')->with('success', "File Master Database & Google Form berhasil diimpor dan disinkronkan sepenuhnya! Total {$count} data siswa tersimpan dalam sistem.");
            } catch (\Exception $e) {
                \Log::warning("Artisan import dual-sheet failed: " . $e->getMessage());
                // Lanjut ke fallback import sheet tunggal
            }
        }

        // Select MASTER sheet if exists (like in TU files), otherwise use first sheet
        $sheet = $spreadsheet->getSheetByName('MASTER') ?: ($spreadsheet->getSheetByName('Data Siswa') ?: $spreadsheet->getActiveSheet());
        $rows = $sheet->toArray();

        if (empty($rows)) {
            return redirect()->route('students.index')->with('error', 'File Excel kosong atau tidak memiliki data.');
        }

        // Extract header row
        $header = array_shift($rows);

        $defaultClassroom = $request->filled('default_classroom_id') ? Classroom::find($request->input('default_classroom_id')) : null;
        $defaultAcademicYear = $request->filled('default_academic_year_id') ? AcademicYear::find($request->input('default_academic_year_id')) : AcademicYear::where('is_active', true)->first();

        // Build Flexible & Robust Column Map from Header Names
        $map = $this->buildImportColumnMap($header);

        $errors = [];
        $importedCount = 0;
        $updatedCount = 0;

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            // Skip completely empty row
            if (empty(array_filter($row, fn($v) => !is_null($v) && trim((string)$v) !== ''))) {
                continue;
            }

            // Extract Identitas Wajib
            $nis = isset($map['nis']) && !empty($row[$map['nis']]) ? trim((string)$row[$map['nis']]) : null;
            $fullName = isset($map['full_name']) && !empty($row[$map['full_name']]) ? trim((string)$row[$map['full_name']]) : null;
            $nik = isset($map['nik']) && !empty($row[$map['nik']]) ? trim((string)$row[$map['nik']]) : null;

            if (empty($fullName)) {
                $errors[] = "Baris {$rowNumber}: Nama lengkap wajib diisi.";
                continue;
            }

            // Helper to get string value
            $getVal = function ($key) use ($map, $row) {
                if (!isset($map[$key])) return null;
                $idx = $map[$key];
                if (!isset($row[$idx]) || is_null($row[$idx])) return null;
                $val = trim((string)$row[$idx]);
                return $val !== '' ? $val : null;
            };

            // Helper to get integer value
            $getInt = function ($key) use ($getVal) {
                $val = $getVal($key);
                return is_numeric($val) ? (int)$val : null;
            };

            // 1. Identitas & Legalitas
            $nickname = $getVal('nickname');
            $genderRaw = $getVal('gender');
            $birthPlace = $getVal('birth_place');
            $birthDateRaw = $getVal('birth_date');
            $nisn = $getVal('nisn');
            $noKk = $getVal('no_kk');
            $birthCertNo = $getVal('birth_certificate_no');
            $religion = $getVal('religion') ?: 'Islam';
            $citizenship = $getVal('citizenship') ?: 'WNI';

            // 2. Inklusi / PDBK
            $studentType = $getVal('student_type') ?: 'reguler';
            if (str_contains(strtolower($studentType), 'pdbk') || str_contains(strtolower($studentType), 'inklusi')) {
                $studentType = 'pdbk';
            } else {
                $studentType = 'reguler';
            }
            $specialNeedsType = $getVal('special_needs_type');
            $specialNeedsNotes = $getVal('special_needs_notes');

            // 3. Rombel & Tapel Resolusi
            $gradeCode = $getVal('code');
            $className = $getVal('class_name');
            $combinedRombel = $getVal('rombel_combined');
            $academicYearStr = $getVal('academic_year');
            $enrolledDateRaw = $getVal('enrolled_date');
            $statusRaw = $getVal('status');

            // 4. Alamat & Domisili
            $address = $getVal('address');
            $dusun = $getVal('dusun');
            $rt = $getVal('rt');
            $rw = $getVal('rw');
            $village = $getVal('village');
            $district = $getVal('district');
            $districtCategory = $getVal('district_category');
            $city = $getVal('city');
            $province = $getVal('province');
            $postalCode = $getVal('postal_code');
            $residenceStatus = $getVal('residence_status');
            $livingWith = $getVal('living_with');
            $distanceToSchool = $getVal('distance_to_school');
            $transportation = $getVal('transportation');
            $travelTimeMinutes = $getInt('travel_time_minutes');
            $homePhone = $getVal('home_phone');

            // 5. Kontak Utama & Darurat
            $parentPhone = $getVal('parent_phone');
            $parentEmail = $getVal('parent_email');
            $emergencyContactName = $getVal('emergency_contact_name');
            $emergencyContactPhone = $getVal('emergency_contact_phone');
            $emergencyContactRelation = $getVal('emergency_contact_relation');

            // 6. Keluarga & Saudara
            $childNumber = $getInt('child_number');
            $siblingsCount = $getInt('siblings_count');
            $stepSiblingsCount = $getInt('step_siblings_count');
            $adoptiveSiblingsCount = $getInt('adoptive_siblings_count');
            $homeLanguage = $getVal('home_language');
            $ethnicGroup = $getVal('ethnic_group');

            // 7. Kesehatan & UKS (Fisik)
            $bloodType = $getVal('blood_type');
            $height = $getVal('height');
            $weight = $getVal('weight');
            $skinColor = $getVal('skin_color');
            $hairType = $getVal('hair_type');
            $hairColor = $getVal('hair_color');
            $severeDisease = $getVal('severe_disease_history');
            $frequentDisease = $getVal('frequent_disease');

            // 8. Data Ayah
            $fatherTitlePrefix = $getVal('father_title_prefix');
            $fatherName = $getVal('father_name');
            $fatherTitleSuffix = $getVal('father_title_suffix');
            $fatherNik = $getVal('father_nik');
            $fatherBirthPlace = $getVal('father_birth_place');
            $fatherBirthDateRaw = $getVal('father_birth_date');
            $fatherReligion = $getVal('father_religion');
            $fatherPhone = $getVal('father_phone');
            $fatherEducation = $getVal('father_education');
            $fatherJob = $getVal('father_job');
            $fatherCompany = $getVal('father_company');
            $fatherCompanyAddress = $getVal('father_company_address');
            $fatherCompanyPhone = $getVal('father_company_phone');
            $fatherIncome = $getVal('father_income');
            $fatherEmail = $getVal('father_email');
            $fatherAddress = $getVal('father_address');
            $fatherSocialMedia = $getVal('father_social_media');

            // 9. Data Ibu
            $motherTitlePrefix = $getVal('mother_title_prefix');
            $motherName = $getVal('mother_name');
            $motherTitleSuffix = $getVal('mother_title_suffix');
            $motherNik = $getVal('mother_nik');
            $motherBirthPlace = $getVal('mother_birth_place');
            $motherBirthDateRaw = $getVal('mother_birth_date');
            $motherReligion = $getVal('mother_religion');
            $motherPhone = $getVal('mother_phone');
            $motherEducation = $getVal('mother_education');
            $motherJob = $getVal('mother_job');
            $motherCompany = $getVal('mother_company');
            $motherCompanyAddress = $getVal('mother_company_address');
            $motherCompanyPhone = $getVal('mother_company_phone');
            $motherIncome = $getVal('mother_income');
            $motherEmail = $getVal('mother_email');
            $motherAddress = $getVal('mother_address');
            $motherSocialMedia = $getVal('mother_social_media');

            // 10. Data Wali
            $guardianTitlePrefix = $getVal('guardian_title_prefix');
            $guardianName = $getVal('guardian_name');
            $guardianTitleSuffix = $getVal('guardian_title_suffix');
            $guardianNik = $getVal('guardian_nik');
            $guardianRelation = $getVal('guardian_relation');
            $isAccompaniedByGuardian = $getVal('is_accompanied_by_guardian');
            $guardianBirthPlace = $getVal('guardian_birth_place');
            $guardianBirthDateRaw = $getVal('guardian_birth_date');
            $guardianReligion = $getVal('guardian_religion');
            $guardianPhone = $getVal('guardian_phone');
            $guardianEducation = $getVal('guardian_education');
            $guardianJob = $getVal('guardian_job');
            $guardianCompany = $getVal('guardian_company');
            $guardianCompanyAddress = $getVal('guardian_company_address');
            $guardianCompanyPhone = $getVal('guardian_company_phone');
            $guardianIncome = $getVal('guardian_income');
            $guardianEmail = $getVal('guardian_email');
            $guardianSocialMedia = $getVal('guardian_social_media');
            $guardianAddress = $getVal('guardian_address');

            // 11. Riwayat Asal Sekolah
            $originCategory = $getVal('origin_category');
            $previousSchool = $getVal('previous_school');
            $previousSchoolAddress = $getVal('previous_school_address');
            $sttbNumberDate = $getVal('sttb_number_date');

            // 12. Harapan, Cita-cita & Catatan Ortu
            $studentHobby = $getVal('student_hobby');
            $studentAspiration = $getVal('student_aspiration');
            $parentAspiration = $getVal('parent_aspiration');
            $plannedSchoolAfter = $getVal('planned_school_after');
            $parentMessage = $getVal('parent_message');
            $parentSuggestion = $getVal('parent_suggestion');
            $notes = $getVal('notes');

            // Normalisasi Gender
            $gender = 'L';
            if ($genderRaw) {
                $gUpper = strtoupper($genderRaw);
                if (in_array($gUpper, ['L', 'LAKI-LAKI', 'MALE', 'PRIA', 'LK', 'M'])) {
                    $gender = 'L';
                } elseif (in_array($gUpper, ['P', 'PEREMPUAN', 'FEMALE', 'WANITA', 'PR', 'F'])) {
                    $gender = 'P';
                }
            }

            // Normalisasi Tanggal
            $birthDate = $this->parseExcelDate($birthDateRaw);
            $fatherBirthDate = $this->parseExcelDate($fatherBirthDateRaw);
            $motherBirthDate = $this->parseExcelDate($motherBirthDateRaw);
            $guardianBirthDate = $this->parseExcelDate($guardianBirthDateRaw);
            $enrolledDate = $this->parseExcelDate($enrolledDateRaw);

            // Status Siswa
            $status = 'aktif';
            if ($statusRaw) {
                $sClean = strtolower(trim($statusRaw));
                if (in_array($sClean, ['aktif', 'lulus', 'mutasi', 'keluar', 'nonaktif'])) {
                    $status = $sClean;
                }
            }

            // Normalisasi Kontak Utama Fallback
            if (empty($parentPhone)) {
                $parentPhone = $fatherPhone ?: ($motherPhone ?: ($guardianPhone ?: null));
            }

            // Resolusi Tahun Ajaran
            $academicYearId = null;
            if ($academicYearStr) {
                $cleanAY = str_replace('-', '/', $academicYearStr);
                $ay = AcademicYear::where('name', $cleanAY)->orWhere('code', $cleanAY)->first();
                if ($ay) {
                    $academicYearId = $ay->id;
                }
            }
            if (!$academicYearId) {
                $academicYearId = $defaultAcademicYear?->id;
            }

            // Dapatkan semua ID semester dalam tahun ajaran yang sama
            $targetAY = $academicYearId ? AcademicYear::find($academicYearId) : null;
            $targetYearIds = $targetAY ? AcademicYear::where('name', $targetAY->name)->pluck('id')->toArray() : ($academicYearId ? [$academicYearId] : []);

            // Resolusi Rombel (Classroom) - Case-Insensitive
            $classroomId = null;

            if ($gradeCode && $className) {
                $cr = Classroom::whereRaw('LOWER(code) = ?', [strtolower($gradeCode)])
                    ->whereRaw('LOWER(name) = ?', [strtolower($className)])
                    ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                        $q->whereIn('academic_year_id', $targetYearIds);
                    })
                    ->first();
                if (!$cr) {
                    $cr = Classroom::whereRaw('LOWER(code) = ?', [strtolower($gradeCode)])
                        ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                            $q->whereIn('academic_year_id', $targetYearIds);
                        })
                        ->first();
                }
                if (!$cr) {
                    $cr = Classroom::whereRaw('LOWER(name) = ?', [strtolower($className)])
                        ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                            $q->whereIn('academic_year_id', $targetYearIds);
                        })
                        ->first();
                }
                if ($cr) $classroomId = $cr->id;
            } elseif ($gradeCode) {
                $cr = Classroom::where(function($q) use ($gradeCode) {
                        $q->whereRaw('LOWER(code) = ?', [strtolower($gradeCode)])
                          ->orWhereRaw('LOWER(name) = ?', [strtolower($gradeCode)]);
                    })
                    ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                        $q->whereIn('academic_year_id', $targetYearIds);
                    })
                    ->first();
                if ($cr) $classroomId = $cr->id;
            } elseif ($className) {
                $cr = Classroom::where(function($q) use ($className) {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($className)])
                          ->orWhere('name', 'like', "%{$className}%");
                    })
                    ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                        $q->whereIn('academic_year_id', $targetYearIds);
                    })
                    ->first();
                if ($cr) $classroomId = $cr->id;
            } elseif ($combinedRombel) {
                $cleanCombined = trim(preg_replace('/[^a-zA-Z0-9\s]/', ' ', $combinedRombel));
                $parts = preg_split('/\s+/', $cleanCombined);
                $firstPart = strtolower($parts[0] ?? '');
                $secondPart = strtolower($parts[1] ?? '');

                $cr = Classroom::where(function($q) use ($combinedRombel, $firstPart, $secondPart) {
                        $q->whereRaw('LOWER(name) = ?', [strtolower($combinedRombel)])
                          ->orWhereRaw('LOWER(code) = ?', [strtolower($combinedRombel)])
                          ->orWhereRaw('LOWER(code) = ?', [$firstPart])
                          ->orWhereRaw('LOWER(name) = ?', [$secondPart])
                          ->orWhere('name', 'like', "%{$combinedRombel}%");
                    })
                    ->when(!empty($targetYearIds), function($q) use ($targetYearIds) {
                        $q->whereIn('academic_year_id', $targetYearIds);
                    })
                    ->first();
                if ($cr) $classroomId = $cr->id;
            }

            // Fallback ke Classroom Default jika dipilih di modal
            if (!$classroomId && $defaultClassroom) {
                $classroomId = $defaultClassroom->id;
                if (!$academicYearId && $defaultClassroom->academic_year_id) {
                    $academicYearId = $defaultClassroom->academic_year_id;
                }
            }

            if (!$classroomId) {
                $identifier = $gradeCode ? ($gradeCode . ' ' . $className) : ($className ?: ($combinedRombel ?: 'tidak terdefinisi'));
                $errors[] = "Baris {$rowNumber}: Rombel '{$identifier}' tidak ditemukan di sistem. Harap periksa nama rombel atau pilih Rombel default pada form import.";
                continue;
            }

            // Prepare Data Array for Upsert
            $dataToSave = [
                // Identitas & Legalitas
                'nis' => $nis,
                'nisn' => $nisn,
                'nik' => $nik,
                'no_kk' => $noKk,
                'birth_certificate_no' => $birthCertNo,
                'citizenship' => $citizenship,
                'full_name' => $fullName,
                'nickname' => $nickname,
                'gender' => $gender,
                'birth_place' => $birthPlace,
                'birth_date' => $birthDate,
                'religion' => $religion,

                // Inklusi
                'student_type' => $studentType,
                'special_needs_type' => $specialNeedsType,
                'special_needs_notes' => $specialNeedsNotes,

                // Rombel & Tapel
                'classroom_id' => $classroomId,
                'academic_year_id' => $academicYearId,
                'status' => $status,
                'enrolled_date' => $enrolledDate,

                // Alamat & Domisili
                'address' => $address,
                'dusun' => $dusun,
                'rt' => $rt,
                'rw' => $rw,
                'village' => $village,
                'district' => $district,
                'district_category' => $districtCategory,
                'city' => $city,
                'province' => $province,
                'postal_code' => $postalCode,
                'residence_status' => $residenceStatus,
                'living_with' => $livingWith,
                'distance_to_school' => $distanceToSchool,
                'transportation' => $transportation,
                'travel_time_minutes' => $travelTimeMinutes,
                'home_phone' => $homePhone,

                // Kontak Utama & Darurat
                'parent_phone' => $parentPhone,
                'parent_email' => $parentEmail,
                'emergency_contact_name' => $emergencyContactName,
                'emergency_contact_phone' => $emergencyContactPhone,
                'emergency_contact_relation' => $emergencyContactRelation,

                // Keluarga & Saudara
                'child_number' => $childNumber,
                'siblings_count' => $siblingsCount,
                'step_siblings_count' => $stepSiblingsCount,
                'adoptive_siblings_count' => $adoptiveSiblingsCount,
                'home_language' => $homeLanguage,
                'ethnic_group' => $ethnicGroup,

                // Kesehatan & UKS (Fisik)
                'blood_type' => $bloodType,
                'height' => $height,
                'weight' => $weight,
                'skin_color' => $skinColor,
                'hair_type' => $hairType,
                'hair_color' => $hairColor,
                'severe_disease_history' => $severeDisease,
                'frequent_disease' => $frequentDisease,

                // Data Ayah
                'father_title_prefix' => $fatherTitlePrefix,
                'father_name' => $fatherName,
                'father_title_suffix' => $fatherTitleSuffix,
                'father_nik' => $fatherNik,
                'father_birth_place' => $fatherBirthPlace,
                'father_birth_date' => $fatherBirthDate,
                'father_religion' => $fatherReligion,
                'father_phone' => $fatherPhone,
                'father_education' => $fatherEducation,
                'father_job' => $fatherJob,
                'father_company' => $fatherCompany,
                'father_company_address' => $fatherCompanyAddress,
                'father_company_phone' => $fatherCompanyPhone,
                'father_income' => $fatherIncome,
                'father_email' => $fatherEmail,
                'father_address' => $fatherAddress,
                'father_social_media' => $fatherSocialMedia,

                // Data Ibu
                'mother_title_prefix' => $motherTitlePrefix,
                'mother_name' => $motherName,
                'mother_title_suffix' => $motherTitleSuffix,
                'mother_nik' => $motherNik,
                'mother_birth_place' => $motherBirthPlace,
                'mother_birth_date' => $motherBirthDate,
                'mother_religion' => $motherReligion,
                'mother_phone' => $motherPhone,
                'mother_education' => $motherEducation,
                'mother_job' => $motherJob,
                'mother_company' => $motherCompany,
                'mother_company_address' => $motherCompanyAddress,
                'mother_company_phone' => $motherCompanyPhone,
                'mother_income' => $motherIncome,
                'mother_email' => $motherEmail,
                'mother_address' => $motherAddress,
                'mother_social_media' => $motherSocialMedia,

                // Data Wali
                'guardian_title_prefix' => $guardianTitlePrefix,
                'guardian_name' => $guardianName,
                'guardian_title_suffix' => $guardianTitleSuffix,
                'guardian_nik' => $guardianNik,
                'guardian_relation' => $guardianRelation,
                'is_accompanied_by_guardian' => $isAccompaniedByGuardian ? (bool)$isAccompaniedByGuardian : null,
                'guardian_birth_place' => $guardianBirthPlace,
                'guardian_birth_date' => $guardianBirthDate,
                'guardian_religion' => $guardianReligion,
                'guardian_phone' => $guardianPhone,
                'guardian_education' => $guardianEducation,
                'guardian_job' => $guardianJob,
                'guardian_company' => $guardianCompany,
                'guardian_company_address' => $guardianCompanyAddress,
                'guardian_company_phone' => $guardianCompanyPhone,
                'guardian_income' => $guardianIncome,
                'guardian_email' => $guardianEmail,
                'guardian_social_media' => $guardianSocialMedia,
                'guardian_address' => $guardianAddress,

                // Asal Sekolah
                'origin_category' => $originCategory,
                'previous_school' => $previousSchool,
                'previous_school_address' => $previousSchoolAddress,
                'sttb_number_date' => $sttbNumberDate,

                // Harapan, Cita-cita & Catatan Ortu
                'student_hobby' => $studentHobby,
                'student_aspiration' => $studentAspiration,
                'parent_aspiration' => $parentAspiration,
                'planned_school_after' => $plannedSchoolAfter,
                'parent_message' => $parentMessage,
                'parent_suggestion' => $parentSuggestion,
                'notes' => $notes,
            ];

            // Pencarian siswa existing (berdasarkan NIS, NIK, atau Nama Lengkap)
            $student = null;
            if (!empty($nis)) {
                $student = Student::where('nis', $nis)->first();
            }
            if (!$student && !empty($nik)) {
                $student = Student::where('nik', $nik)->first();
            }
            if (!$student && !empty($fullName)) {
                $student = Student::where('full_name', $fullName)->first();
            }

            if ($student) {
                $filteredData = array_filter($dataToSave, fn($v) => !is_null($v));
                $student->update($filteredData);
                $updatedCount++;
            } else {
                $student = Student::create($dataToSave);
                $importedCount++;
            }

            // Sync Classroom History
            if ($student && $student->classroom_id && $student->academic_year_id) {
                \App\Models\StudentClassroomHistory::updateOrCreate([
                    'student_id' => $student->id,
                    'academic_year_id' => $student->academic_year_id,
                ], [
                    'classroom_id' => $student->classroom_id,
                    'status' => $student->status === 'lulus' ? 'lulus' : ($student->status === 'mutasi' ? 'mutasi' : 'naik_kelas'),
                ]);
            }
        }

        $msg = "Proses impor selesai! {$importedCount} data siswa baru berhasil ditambahkan";
        if ($updatedCount > 0) {
            $msg .= ", {$updatedCount} data siswa diperbarui";
        }
        $msg .= ".";

        if (count($errors) > 0) {
            return redirect()->route('students.index')
                ->with('success', $msg)
                ->with('import_errors', $errors);
        }

        return redirect()->route('students.index')->with('success', $msg);
    }

    /**
     * Parse flexible Excel date formats (Numeric serial, DD/MM/YYYY, YYYY-MM-DD, Indonesian month names).
     */
    protected function parseExcelDate($raw): ?string
    {
        if (empty($raw)) return null;

        try {
            $raw = trim((string)$raw);

            // 1. Excel numeric serial date (e.g. 43637 / 44002)
            if (is_numeric($raw) && (int)$raw > 10000 && (int)$raw < 70000) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$raw)->format('Y-m-d');
            }

            // 2. Format dd/mm/yyyy or dd-mm-yyyy or dd.mm.yyyy (e.g. 20/06/2019)
            if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $raw, $m)) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
                $year = $m[3];
                if ((int)$day <= 31 && (int)$month <= 12) {
                    return "{$year}-{$month}-{$day}";
                }
                return \Carbon\Carbon::parse($raw)->format('Y-m-d');
            }

            // 3. Format yyyy-mm-dd or yyyy/mm/dd (e.g. 2019-06-20)
            if (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/', $raw, $m)) {
                $year = $m[1];
                $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
                $day = str_pad($m[3], 2, '0', STR_PAD_LEFT);
                return "{$year}-{$month}-{$day}";
            }

            // 4. Fallback Indonesian Month text (e.g. 20 Juni 2019)
            $indoMonths = [
                'januari' => 'january', 'februari' => 'february', 'maret' => 'march',
                'april' => 'april', 'mei' => 'may', 'juni' => 'june',
                'juli' => 'july', 'agustus' => 'august', 'september' => 'september',
                'oktober' => 'october', 'november' => 'november', 'desember' => 'december',
                'agu' => 'aug', 'okt' => 'oct', 'des' => 'dec'
            ];
            $cleanDate = strtolower($raw);
            foreach ($indoMonths as $idm => $enm) {
                $cleanDate = str_replace($idm, $enm, $cleanDate);
            }
            return \Carbon\Carbon::parse($cleanDate)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Map Excel column headers flexibly to database attributes.
     */
    protected function buildImportColumnMap(array $header): array
    {
        $map = [];
        $hasSeparateRombel = false;

        foreach ($header as $cIdx => $cVal) {
            $rawText = trim((string)$cVal);
            $clean = strtolower($rawText);
            if ($clean === '') continue;

            // --- 1. DATA AYAH ---
            if (str_contains($clean, 'ayah')) {
                if (str_contains($clean, 'gelar depan') || str_contains($clean, 'prefix')) {
                    $map['father_title_prefix'] = $cIdx;
                } elseif (str_contains($clean, 'gelar belakang') || str_contains($clean, 'suffix')) {
                    $map['father_title_suffix'] = $cIdx;
                } elseif (str_contains($clean, 'nik') || str_contains($clean, 'ktp')) {
                    $map['father_nik'] = $cIdx;
                } elseif (str_contains($clean, 'tempat lahir') || (str_contains($clean, 'tempat') && !str_contains($clean, 'bekerja'))) {
                    $map['father_birth_place'] = $cIdx;
                } elseif (str_contains($clean, 'tanggal') || str_contains($clean, 'tgl')) {
                    $map['father_birth_date'] = $cIdx;
                } elseif (str_contains($clean, 'agama')) {
                    $map['father_religion'] = $cIdx;
                } elseif (str_contains($clean, 'alamat') && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['father_company_address'] = $cIdx;
                } elseif (str_contains($clean, 'alamat')) {
                    $map['father_address'] = $cIdx;
                } elseif (str_contains($clean, 'sosial media') || str_contains($clean, 'sosmed') || str_contains($clean, 'medsos') || str_contains($clean, 'ig') || str_contains($clean, 'instagram')) {
                    $map['father_social_media'] = $cIdx;
                } elseif ((str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'hp')) && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['father_company_phone'] = $cIdx;
                } elseif (str_contains($clean, 'instansi') || str_contains($clean, 'tempat bekerja') || str_contains($clean, 'perusahaan')) {
                    $map['father_company'] = $cIdx;
                } elseif (str_contains($clean, 'handphone') || str_contains($clean, 'hp') || str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'whatsapp') || preg_match('/\bwa\b/', $clean) || str_contains($clean, 'ponsel')) {
                    $map['father_phone'] = $cIdx;
                } elseif (str_contains($clean, 'pendidikan') || str_contains($clean, 'lulusan')) {
                    $map['father_education'] = $cIdx;
                } elseif (str_contains($clean, 'penghasilan') || str_contains($clean, 'gaji') || str_contains($clean, 'pendapatan')) {
                    $map['father_income'] = $cIdx;
                } elseif (str_contains($clean, 'email')) {
                    $map['father_email'] = $cIdx;
                } elseif (str_contains($clean, 'pekerjaan') || str_contains($clean, 'profesi') || str_contains($clean, 'kerja')) {
                    $map['father_job'] = $cIdx;
                } elseif (str_contains($clean, 'nama')) {
                    $map['father_name'] = $cIdx;
                }
                continue;
            }

            // --- 2. DATA IBU ---
            if (str_contains($clean, 'ibu')) {
                if (str_contains($clean, 'gelar depan') || str_contains($clean, 'prefix')) {
                    $map['mother_title_prefix'] = $cIdx;
                } elseif (str_contains($clean, 'gelar belakang') || str_contains($clean, 'suffix')) {
                    $map['mother_title_suffix'] = $cIdx;
                } elseif (str_contains($clean, 'nik') || str_contains($clean, 'ktp')) {
                    $map['mother_nik'] = $cIdx;
                } elseif (str_contains($clean, 'tempat lahir') || (str_contains($clean, 'tempat') && !str_contains($clean, 'bekerja'))) {
                    $map['mother_birth_place'] = $cIdx;
                } elseif (str_contains($clean, 'tanggal') || str_contains($clean, 'tgl')) {
                    $map['mother_birth_date'] = $cIdx;
                } elseif (str_contains($clean, 'agama')) {
                    $map['mother_religion'] = $cIdx;
                } elseif (str_contains($clean, 'alamat') && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['mother_company_address'] = $cIdx;
                } elseif (str_contains($clean, 'alamat')) {
                    $map['mother_address'] = $cIdx;
                } elseif (str_contains($clean, 'sosial media') || str_contains($clean, 'sosmed') || str_contains($clean, 'medsos') || str_contains($clean, 'ig') || str_contains($clean, 'instagram')) {
                    $map['mother_social_media'] = $cIdx;
                } elseif ((str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'hp')) && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['mother_company_phone'] = $cIdx;
                } elseif (str_contains($clean, 'instansi') || str_contains($clean, 'tempat bekerja') || str_contains($clean, 'perusahaan')) {
                    $map['mother_company'] = $cIdx;
                } elseif (str_contains($clean, 'handphone') || str_contains($clean, 'hp') || str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'whatsapp') || preg_match('/\bwa\b/', $clean) || str_contains($clean, 'ponsel')) {
                    $map['mother_phone'] = $cIdx;
                } elseif (str_contains($clean, 'pendidikan') || str_contains($clean, 'lulusan')) {
                    $map['mother_education'] = $cIdx;
                } elseif (str_contains($clean, 'penghasilan') || str_contains($clean, 'gaji') || str_contains($clean, 'pendapatan')) {
                    $map['mother_income'] = $cIdx;
                } elseif (str_contains($clean, 'email')) {
                    $map['mother_email'] = $cIdx;
                } elseif (str_contains($clean, 'pekerjaan') || str_contains($clean, 'profesi') || str_contains($clean, 'kerja')) {
                    $map['mother_job'] = $cIdx;
                } elseif (str_contains($clean, 'nama')) {
                    $map['mother_name'] = $cIdx;
                }
                continue;
            }

            // --- 3. DATA WALI ---
            if (str_contains($clean, 'wali')) {
                if (str_contains($clean, 'gelar depan') || str_contains($clean, 'prefix')) {
                    $map['guardian_title_prefix'] = $cIdx;
                } elseif (str_contains($clean, 'gelar belakang') || str_contains($clean, 'suffix')) {
                    $map['guardian_title_suffix'] = $cIdx;
                } elseif (str_contains($clean, 'didampingi') || str_contains($clean, 'bersama wali')) {
                    $map['is_accompanied_by_guardian'] = $cIdx;
                } elseif (str_contains($clean, 'nik') || str_contains($clean, 'ktp')) {
                    $map['guardian_nik'] = $cIdx;
                } elseif (str_contains($clean, 'hubungan')) {
                    $map['guardian_relation'] = $cIdx;
                } elseif (str_contains($clean, 'tempat lahir') || (str_contains($clean, 'tempat') && !str_contains($clean, 'tinggal'))) {
                    $map['guardian_birth_place'] = $cIdx;
                } elseif (str_contains($clean, 'tanggal') || str_contains($clean, 'tgl')) {
                    $map['guardian_birth_date'] = $cIdx;
                } elseif (str_contains($clean, 'agama')) {
                    $map['guardian_religion'] = $cIdx;
                } elseif (str_contains($clean, 'alamat') && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['guardian_company_address'] = $cIdx;
                } elseif (str_contains($clean, 'alamat')) {
                    $map['guardian_address'] = $cIdx;
                } elseif (str_contains($clean, 'sosial media') || str_contains($clean, 'sosmed') || str_contains($clean, 'medsos') || str_contains($clean, 'ig') || str_contains($clean, 'instagram')) {
                    $map['guardian_social_media'] = $cIdx;
                } elseif ((str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'hp')) && (str_contains($clean, 'instansi') || str_contains($clean, 'kantor'))) {
                    $map['guardian_company_phone'] = $cIdx;
                } elseif (str_contains($clean, 'instansi') || str_contains($clean, 'tempat bekerja') || str_contains($clean, 'perusahaan')) {
                    $map['guardian_company'] = $cIdx;
                } elseif (str_contains($clean, 'handphone') || str_contains($clean, 'hp') || str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'whatsapp') || preg_match('/\bwa\b/', $clean) || str_contains($clean, 'ponsel')) {
                    $map['guardian_phone'] = $cIdx;
                } elseif (str_contains($clean, 'pendidikan') || str_contains($clean, 'lulusan')) {
                    $map['guardian_education'] = $cIdx;
                } elseif (str_contains($clean, 'penghasilan') || str_contains($clean, 'gaji') || str_contains($clean, 'pendapatan')) {
                    $map['guardian_income'] = $cIdx;
                } elseif (str_contains($clean, 'email')) {
                    $map['guardian_email'] = $cIdx;
                } elseif (str_contains($clean, 'pekerjaan') || str_contains($clean, 'profesi') || str_contains($clean, 'kerja')) {
                    $map['guardian_job'] = $cIdx;
                } elseif (str_contains($clean, 'nama')) {
                    $map['guardian_name'] = $cIdx;
                }
                continue;
            }

            // --- KONTAK DARURAT ---
            if (str_contains($clean, 'darurat') || str_contains($clean, 'emergency')) {
                if (str_contains($clean, 'hubungan') || str_contains($clean, 'status') || str_contains($clean, 'relasi')) {
                    $map['emergency_contact_relation'] = $cIdx;
                } elseif (str_contains($clean, 'telepon') || str_contains($clean, 'telp') || str_contains($clean, 'hp') || str_contains($clean, 'wa') || str_contains($clean, 'nomor') || str_contains($clean, 'no')) {
                    $map['emergency_contact_phone'] = $cIdx;
                } elseif (str_contains($clean, 'nama')) {
                    $map['emergency_contact_name'] = $cIdx;
                }
                continue;
            }

            // --- HARAPAN, HOBI, CITA-CITA & PESAN ORTU ---
            if (str_contains($clean, 'hobi') || str_contains($clean, 'kegemaran')) {
                $map['student_hobby'] = $cIdx;
                continue;
            }
            if (str_contains($clean, 'cita-cita') || str_contains($clean, 'cita cita') || str_contains($clean, 'harapan')) {
                if (str_contains($clean, 'ortu') || str_contains($clean, 'orang tua') || str_contains($clean, 'ayah') || str_contains($clean, 'ibu')) {
                    $map['parent_aspiration'] = $cIdx;
                } else {
                    $map['student_aspiration'] = $cIdx;
                }
                continue;
            }
            if (str_contains($clean, 'sekolah lanjutan') || str_contains($clean, 'rencana sekolah') || str_contains($clean, 'sma') || str_contains($clean, 'smk')) {
                $map['planned_school_after'] = $cIdx;
                continue;
            }
            if (str_contains($clean, 'pesan') && (str_contains($clean, 'ortu') || str_contains($clean, 'orang tua') || str_contains($clean, 'sekolah'))) {
                $map['parent_message'] = $cIdx;
                continue;
            }
            if (str_contains($clean, 'saran') && (str_contains($clean, 'ortu') || str_contains($clean, 'orang tua') || str_contains($clean, 'sekolah'))) {
                $map['parent_suggestion'] = $cIdx;
                continue;
            }

            // --- 4. IDENTITAS & LEGALITAS SISWA ---
            if (str_contains($clean, 'nisn')) {
                $map['nisn'] = $cIdx;
            } elseif ((preg_match('/\bnis\b/', $clean) || str_starts_with($clean, 'nis')) && !str_contains($clean, 'jenis') && !str_contains($clean, 'teknis')) {
                $map['nis'] = $cIdx;
            } elseif (str_contains($clean, 'nama siswa') || str_contains($clean, 'nama lengkap') || (str_contains($clean, 'nama') && (str_contains($clean, 'peserta didik') || str_contains($clean, 'murid'))) || $clean === 'nama') {
                $map['full_name'] = $cIdx;
            } elseif (str_contains($clean, 'panggilan') || str_contains($clean, 'nickname')) {
                $map['nickname'] = $cIdx;
            } elseif ($clean === 'sex' || $clean === 'jk' || $clean === 'l/p' || $clean === 'gender' || str_contains($clean, 'jenis kelamin') || str_contains($clean, 'kelamin')) {
                $map['gender'] = $cIdx;
            } elseif (str_contains($clean, 'tempat lahir')) {
                $map['birth_place'] = $cIdx;
            } elseif (str_contains($clean, 'tanggal lahir') || str_contains($clean, 'tgl lahir')) {
                $map['birth_date'] = $cIdx;
            } elseif (str_contains($clean, 'no kk') || str_contains($clean, 'kartu keluarga') || $clean === 'kk') {
                $map['no_kk'] = $cIdx;
            } elseif (str_contains($clean, 'akta') || str_contains($clean, 'akte')) {
                $map['birth_certificate_no'] = $cIdx;
            } elseif (preg_match('/\bnik\b/', $clean) || str_starts_with($clean, 'nik') || str_contains($clean, 'nik anak') || str_contains($clean, 'nik siswa')) {
                $map['nik'] = $cIdx;
            } elseif (str_contains($clean, 'kewarganegaraan') || str_contains($clean, 'warga negara') || str_contains($clean, 'citizenship')) {
                $map['citizenship'] = $cIdx;
            } elseif (str_contains($clean, 'agama') || str_contains($clean, 'kepercayaan')) {
                $map['religion'] = $cIdx;
            }

            // --- 5. INKLUSI & PDBK ---
            elseif (str_contains($clean, 'ketunaan') || (str_contains($clean, 'kebutuhan khusus') && !str_contains($clean, 'catatan'))) {
                $map['special_needs_type'] = $cIdx;
            } elseif (str_contains($clean, 'catatan kebutuhan') || (str_contains($clean, 'kebutuhan') && str_contains($clean, 'catatan'))) {
                $map['special_needs_notes'] = $cIdx;
            } elseif (str_contains($clean, 'jenis peserta didik') || str_contains($clean, 'tipe siswa') || str_contains($clean, 'pdbk') || str_contains($clean, 'inklusi') || str_contains($clean, 'reguler')) {
                $map['student_type'] = $cIdx;
            }

            // --- 6. ROMBEL & TAPEL ---
            elseif (str_contains($clean, 'grade') || str_contains($clean, 'kode rombel') || str_contains($clean, 'kode kelas') || $clean === 'kelas') {
                $map['code'] = $cIdx;
                $hasSeparateRombel = true;
            } elseif (str_contains($clean, 'class name') || str_contains($clean, 'nama kelas') || str_contains($clean, 'julukan') || str_contains($clean, 'classname')) {
                $map['class_name'] = $cIdx;
                $hasSeparateRombel = true;
            } elseif (str_contains($clean, 'rombel') && !$hasSeparateRombel) {
                $map['rombel_combined'] = $cIdx;
            } elseif (str_contains($clean, 'tahun') || str_contains($clean, 'tapel') || str_contains($clean, 'ajaran')) {
                $map['academic_year'] = $cIdx;
            } elseif (str_contains($clean, 'tanggal diterima') || str_contains($clean, 'tanggal masuk') || str_contains($clean, 'tgl masuk') || str_contains($clean, 'tgl diterima')) {
                $map['enrolled_date'] = $cIdx;
            }

            // --- 7. ALAMAT & DOMISILI SISWA ---
            elseif (str_contains($clean, 'dusun') || str_contains($clean, 'lingkungan') || str_contains($clean, 'dukuh')) {
                $map['dusun'] = $cIdx;
            } elseif (str_contains($clean, 'tinggal bersama') || str_contains($clean, 'bersama siapa')) {
                $map['living_with'] = $cIdx;
            } elseif (str_contains($clean, 'transportasi') || str_contains($clean, 'kendaraan') || str_contains($clean, 'berangkat')) {
                $map['transportation'] = $cIdx;
            } elseif (str_contains($clean, 'waktu tempuh') || str_contains($clean, 'lama perjalanan')) {
                $map['travel_time_minutes'] = $cIdx;
            } elseif ((str_contains($clean, 'alamat rumah') || str_contains($clean, 'alamat tempat tinggal') || str_contains($clean, 'alamat') || str_contains($clean, 'domisili') || str_contains($clean, 'jalan')) && !str_contains($clean, 'tk') && !str_contains($clean, 'sekolah') && !str_contains($clean, 'kantor')) {
                $map['address'] = $cIdx;
            } elseif (!isset($map['rt']) && ($clean === 'rt' || str_starts_with($clean, 'rt ') || str_ends_with($clean, ' rt'))) {
                $map['rt'] = $cIdx;
            } elseif (!isset($map['rw']) && ($clean === 'rw' || str_starts_with($clean, 'rw ') || str_ends_with($clean, ' rw'))) {
                $map['rw'] = $cIdx;
            } elseif (!isset($map['village']) && (str_contains($clean, 'kelurahan') || str_contains($clean, 'desa'))) {
                $map['village'] = $cIdx;
            } elseif (str_contains($clean, 'sebaran kecamatan') || str_contains($clean, 'kategori wilayah') || str_contains($clean, 'dalam kota') || str_contains($clean, 'luar kota')) {
                $map['district_category'] = $cIdx;
            } elseif (!isset($map['district']) && str_contains($clean, 'kecamatan')) {
                $map['district'] = $cIdx;
            } elseif (!isset($map['city']) && (str_contains($clean, 'kabupaten') || str_contains($clean, 'kota') || str_contains($clean, 'kab'))) {
                $map['city'] = $cIdx;
            } elseif (str_contains($clean, 'provinsi') || str_contains($clean, 'propinsi')) {
                $map['province'] = $cIdx;
            } elseif (str_contains($clean, 'kode pos') || str_contains($clean, 'kodepos') || str_contains($clean, 'pos')) {
                $map['postal_code'] = $cIdx;
            } elseif (str_contains($clean, 'status tempat tinggal') || str_contains($clean, 'status tinggal')) {
                $map['residence_status'] = $cIdx;
            } elseif (str_contains($clean, 'jarak')) {
                $map['distance_to_school'] = $cIdx;
            } elseif (str_contains($clean, 'telepon rumah') || str_contains($clean, 'telp rumah') || str_contains($clean, 'tlp rumah')) {
                $map['home_phone'] = $cIdx;
            } elseif (str_contains($clean, 'handphone') || str_contains($clean, 'whatsapp') || str_contains($clean, 'hp ortu') || str_contains($clean, 'no wa')) {
                $map['parent_phone'] = $cIdx;
            }

            // --- 8. KELUARGA & SAUDARA ---
            elseif (str_contains($clean, 'anak ke')) {
                $map['child_number'] = $cIdx;
            } elseif (str_contains($clean, 'saudara tiri') || str_contains($clean, 'tiri')) {
                $map['step_siblings_count'] = $cIdx;
            } elseif (str_contains($clean, 'saudara angkat') || str_contains($clean, 'angkat')) {
                $map['adoptive_siblings_count'] = $cIdx;
            } elseif (str_contains($clean, 'saudara kandung') || str_contains($clean, 'kandung') || str_contains($clean, 'saudara')) {
                $map['siblings_count'] = $cIdx;
            } elseif (str_contains($clean, 'bahasa')) {
                $map['home_language'] = $cIdx;
            } elseif (str_contains($clean, 'suku')) {
                $map['ethnic_group'] = $cIdx;
            }

            // --- 9. KESEHATAN & FISIK (UKS) ---
            elseif (str_contains($clean, 'gol darah') || str_contains($clean, 'golongan darah') || str_contains($clean, 'darah')) {
                $map['blood_type'] = $cIdx;
            } elseif ($clean === 'bb' || str_contains($clean, 'berat badan') || str_starts_with($clean, 'berat')) {
                $map['weight'] = $cIdx;
            } elseif ($clean === 'tb' || str_contains($clean, 'tinggi badan') || str_starts_with($clean, 'tinggi')) {
                $map['height'] = $cIdx;
            } elseif (str_contains($clean, 'warna kulit') || str_contains($clean, 'kulit')) {
                $map['skin_color'] = $cIdx;
            } elseif (str_contains($clean, 'jenis rambut') || str_contains($clean, 'bentuk rambut')) {
                $map['hair_type'] = $cIdx;
            } elseif (str_contains($clean, 'warna rambut')) {
                $map['hair_color'] = $cIdx;
            } elseif (str_contains($clean, 'penyakit berat') || str_contains($clean, 'riwayat penyakit') || str_contains($clean, 'berat/kronis')) {
                $map['severe_disease_history'] = $cIdx;
            } elseif (str_contains($clean, 'sering diderita') || str_contains($clean, 'penyakit sering') || str_contains($clean, 'keluhan')) {
                $map['frequent_disease'] = $cIdx;
            }

            // --- 10. ASAL SEKOLAH & LAINNYA ---
            elseif (str_contains($clean, 'asal peserta didik') || str_contains($clean, 'kategori asal') || str_contains($clean, 'jalur masuk')) {
                $map['origin_category'] = $cIdx;
            } elseif (str_contains($clean, 'alamat tk') || (str_contains($clean, 'asal') && str_contains($clean, 'alamat')) || (str_contains($clean, 'sekolah') && str_contains($clean, 'alamat'))) {
                $map['previous_school_address'] = $cIdx;
            } elseif (str_contains($clean, 'nama tk') || str_contains($clean, 'asal sekolah') || str_contains($clean, 'sekolah asal') || str_contains($clean, 'sekolah sebelumnya')) {
                $map['previous_school'] = $cIdx;
            } elseif (str_contains($clean, 'sttb') || str_contains($clean, 'ijazah')) {
                $map['sttb_number_date'] = $cIdx;
            } elseif (str_contains($clean, 'catatan') && !str_contains($clean, 'kebutuhan')) {
                $map['notes'] = $cIdx;
            } elseif (str_contains($clean, 'status') && !str_contains($clean, 'hubungan') && !str_contains($clean, 'tinggal') && !str_contains($clean, 'wali')) {
                $map['status'] = $cIdx;
            }
        }

        return $map;
    }
}

