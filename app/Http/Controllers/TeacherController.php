<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class TeacherController extends Controller
{
    /**
     * Get the teacher type model.
     */
    private function getTeacherType()
    {
        return EmployeeType::firstOrCreate(
            ['code' => 'teacher'],
            ['name' => 'Guru', 'description' => 'Tenaga Pendidik']
        );
    }

    /**
     * Display a listing of teachers.
     */
    public function index(Request $request)
    {
        $teacherType = $this->getTeacherType();
        $query = Employee::where('employee_type_id', $teacherType->id);

        // Filter by school unit if configured
        $schoolUnit = config('app.school_unit');
        if ($schoolUnit) {
            $query->where('unit', $schoolUnit);
        }

        // Apply Search
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('niy', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('additional_position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Calculate statistics
        $statsQuery = Employee::where('employee_type_id', $teacherType->id);
        if ($schoolUnit) {
            $statsQuery->where('unit', $schoolUnit);
        }

        $totalGuru = (clone $statsQuery)->count();
        $guruMale = (clone $statsQuery)->where('gender', 'Male')->count();
        $guruFemale = (clone $statsQuery)->where('gender', 'Female')->count();
        
        $certifiedCount = (clone $statsQuery)->whereNotNull('nuptk')->where('nuptk', '!=', '')->count();
        $certifiedPercent = $totalGuru > 0 ? round(($certifiedCount / $totalGuru) * 100) : 0;

        $perPage = $request->input('per_page', 10);
        if ($perPage === 'all') {
            $perPage = $query->count() > 0 ? $query->count() : 1;
        }
        $teachers = $query->orderBy('name', 'asc')->paginate($perPage)->withQueryString();

        return mobile_view('admin.teachers.index', compact('teachers', 'totalGuru', 'guruMale', 'guruFemale', 'certifiedPercent'));
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create()
    {
        return redirect()->route('teachers.index');
    }

    /**
     * Store a newly created teacher in storage.
     */
    public function store(Request $request)
    {
                $messages = [
            'front_title.max' => 'Gelar depan tidak boleh lebih dari 50 karakter.',
            'back_title.max' => 'Gelar belakang tidak boleh lebih dari 50 karakter.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'birth_place.max' => 'Tempat lahir terlalu panjang (maks. 255 karakter).',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'address.max' => 'Alamat terlalu panjang (maks. 255 karakter).',
            'phone.max' => 'Nomor HP tidak boleh lebih dari 20 karakter.',
            'nik.max' => 'NIK tidak boleh lebih dari 255 karakter.',
            'niy.max' => 'NIY tidak boleh lebih dari 255 karakter.',
            'nuptk.max' => 'NUPTK tidak boleh lebih dari 255 karakter.',
            'last_education.max' => 'Pendidikan terakhir terlalu panjang.',
            'major.max' => 'Jurusan terlalu panjang.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2MB.',
            'photo.uploaded' => 'Gagal mengunggah foto. Ukuran file kemungkinan terlalu besar (maksimal 2MB) atau format tidak didukung.',
        ];
        $validated = $request->validate([
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255|unique:employees,email',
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
        ], $messages);

        // Handle file upload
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

        $teacherType = $this->getTeacherType();
        $validated['employee_type_id'] = $teacherType->id;
        $validated['unit'] = config('app.school_unit') ?: 'sd';

        Employee::create($validated);

        return redirect()->route('teachers.index')->with('success', 'Berhasil menambahkan data guru baru!');
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit($id)
    {
        $teacherType = $this->getTeacherType();
        $teacher = Employee::where('employee_type_id', $teacherType->id)->findOrFail($id);
        return view('admin.teachers.edit', compact('teacher'));
    }

    /**
     * Update the specified teacher in storage.
     */
    public function update(Request $request, $id)
    {
        $teacherType = $this->getTeacherType();
        $teacher = Employee::where('employee_type_id', $teacherType->id)->findOrFail($id);

                $messages = [
            'front_title.max' => 'Gelar depan tidak boleh lebih dari 50 karakter.',
            'back_title.max' => 'Gelar belakang tidak boleh lebih dari 50 karakter.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'birth_place.max' => 'Tempat lahir terlalu panjang (maks. 255 karakter).',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'address.max' => 'Alamat terlalu panjang (maks. 255 karakter).',
            'phone.max' => 'Nomor HP tidak boleh lebih dari 20 karakter.',
            'nik.max' => 'NIK tidak boleh lebih dari 255 karakter.',
            'niy.max' => 'NIY tidak boleh lebih dari 255 karakter.',
            'nuptk.max' => 'NUPTK tidak boleh lebih dari 255 karakter.',
            'last_education.max' => 'Pendidikan terakhir terlalu panjang.',
            'major.max' => 'Jurusan terlalu panjang.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2MB.',
            'photo.uploaded' => 'Gagal mengunggah foto. Ukuran file kemungkinan terlalu besar (maksimal 2MB) atau format tidak didukung.',
        ];
        $validated = $request->validate([
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255|unique:employees,email,' . $id,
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
        ], $messages);

        // Handle file upload
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($teacher->photo) {
                $oldPath = str_contains($teacher->photo, 'photos/') ? $teacher->photo : 'photos/' . $teacher->photo;
                Storage::disk('public')->delete($oldPath);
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

        $teacher->update($validated);

        return redirect()->back()->with('success', 'Berhasil memperbarui data guru!');
    }

    /**
     * Remove the specified teacher from storage.
     */
    public function destroy($id)
    {
        $teacherType = $this->getTeacherType();
        $teacher = Employee::where('employee_type_id', $teacherType->id)->findOrFail($id);

        // Delete photo file if exists
        if ($teacher->photo) {
            $oldPath = str_contains($teacher->photo, 'photos/') ? $teacher->photo : 'photos/' . $teacher->photo;
            Storage::disk('public')->delete($oldPath);
        }

        $teacher->delete();

        return redirect()->back()->with('success', 'Berhasil menghapus data guru!');
    }

    /**
     * Download Excel template for teachers.
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = [
            'Gelar Depan',
            'Nama Lengkap',
            'Gelar Belakang',
            'Email',
            'Unit Sekolah (smp)',
            'Jenis Kelamin (L/P)',
            'Tempat Lahir',
            'Tanggal Lahir (YYYY-MM-DD)',
            'NIK',
            'NIY',
            'NUPTK',
            'NO UKG',
            'NRG',
            'Pangkat / Golongan',
            'Pendidikan Terakhir',
            'Jurusan',
            'Jabatan Utama',
            'Jabatan Tambahan',
            'Tanggal Mulai Tugas (YYYY-MM-DD)',
            'Status Kepegawaian',
            'Tanggal Diangkat (YYYY-MM-DD)',
            'Tanggal SK Terakhir (YYYY-MM-DD)',
            'Nomor SK Terakhir',
            'Masa Kerja Golongan',
            'Alamat',
            'No. HP / WA',
            'Catatan',
            'ID ZKTeco (Alfanumerik)',
            'Status (Active/Leave/Inactive)'
        ];

        // Example data row
        $example = [
            'Dr.',
            'Budi Santoso',
            'S.Pd.',
            'budi@example.com',
            config('app.school_unit') ?: 'sd',
            'L',
            'Malang',
            '1985-01-01',
            '3573010101850001',
            '123456',
            '198501012010121002',
            'UKG-001',
            'NRG-123',
            'Gol III/A',
            'S1 Administrasi',
            'Administrasi Perkantoran',
            'Guru Kelas',
            'Wali Kelas',
            '2010-01-01',
            'PTT',
            '2010-01-01',
            '2025-01-01',
            'SK-001/2025',
            '15 Tahun',
            'Jl. Merdeka No. 1, Malang',
            '081234567890',
            '-',
            '',
            'Active'
        ];

        // Put headers in row 1
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }

        // Put example in row 2
        foreach ($example as $colIndex => $val) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '2', $val);
        }

        // Format headers (bold text & light gray background fill)
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = 'A1:' . $lastCol . '1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        // Auto-size columns
        foreach (range(1, count($headers)) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Guru.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import teachers from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls'
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file wajib berupa .xlsx atau .xls.'
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Remove header row
        $header = array_shift($rows);

        $errors = [];
        $importedCount = 0;
        $teacherType = $this->getTeacherType();

        foreach ($rows as $index => $row) {
            // Skip empty rows (must have name)
            if (empty($row[1])) {
                continue;
            }

            // Map variables
            $front_title = !empty($row[0]) ? trim($row[0]) : null;
            $name = trim($row[1]);
            $back_title = !empty($row[2]) ? trim($row[2]) : null;
            $email = !empty($row[3]) ? trim($row[3]) : null;
            $unit = strtolower(trim($row[4]));
            $gender = trim($row[5]);
            $birth_place = !empty($row[6]) ? trim($row[6]) : null;
            $birth_date = !empty($row[7]) ? date('Y-m-d', strtotime(trim($row[7]))) : null;
            $nik = !empty($row[8]) ? trim($row[8]) : null;
            $niy = !empty($row[9]) ? trim($row[9]) : null;
            $nuptk = !empty($row[10]) ? trim($row[10]) : null;
            $no_ukg = !empty($row[11]) ? trim($row[11]) : null;
            $nrg = !empty($row[12]) ? trim($row[12]) : null;
            $pangkat_golongan = !empty($row[13]) ? trim($row[13]) : null;
            $last_education = !empty($row[14]) ? trim($row[14]) : null;
            $major = !empty($row[15]) ? trim($row[15]) : null;
            $position = !empty($row[16]) ? trim($row[16]) : null;
            $additional_position = !empty($row[17]) ? trim($row[17]) : null;
            $task_start_date = !empty($row[18]) ? date('Y-m-d', strtotime(trim($row[18]))) : null;
            $employment_status = !empty($row[19]) ? trim($row[19]) : null;
            $appointment_date = !empty($row[20]) ? date('Y-m-d', strtotime(trim($row[20]))) : null;
            $last_sk_date = !empty($row[21]) ? date('Y-m-d', strtotime(trim($row[21]))) : null;
            $last_sk_number = !empty($row[22]) ? trim($row[22]) : null;
            $work_period = !empty($row[23]) ? trim($row[23]) : null;
            $address = !empty($row[24]) ? trim($row[24]) : null;
            $phone = !empty($row[25]) ? trim($row[25]) : null;
            $notes = !empty($row[26]) ? trim($row[26]) : null;
            $zkteco_uid = !empty($row[27]) ? trim($row[27]) : null;
            $status = !empty($row[28]) ? trim($row[28]) : 'Active';

            $schoolUnit = config('app.school_unit');
            if ($schoolUnit && $unit !== $schoolUnit) {
                $errors[] = "Baris " . ($index + 2) . ": Unit sekolah harus '{$schoolUnit}' sesuai konfigurasi sistem.";
                continue;
            }

            if (!in_array($unit, ['paud', 'sd', 'smp'])) {
                $errors[] = "Baris " . ($index + 2) . ": Unit sekolah harus 'paud', 'sd', atau 'smp'.";
                continue;
            }

            // Translasi L/P ke Male/Female
            if (strtoupper($gender) === 'L' || strtolower($gender) === 'laki-laki' || strtolower($gender) === 'male') {
                $gender = 'Male';
            } elseif (strtoupper($gender) === 'P' || strtolower($gender) === 'perempuan' || strtolower($gender) === 'female') {
                $gender = 'Female';
            }

            if (!in_array($gender, ['Male', 'Female'])) {
                $errors[] = "Baris " . ($index + 2) . ": Jenis kelamin harus 'L' atau 'P'.";
                continue;
            }

            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                if (Employee::where('email', $email)->exists()) {
                    $errors[] = "Baris " . ($index + 2) . ": Email '{$email}' sudah terdaftar.";
                    continue;
                }
            }

            if ($nik && Employee::where('nik', $nik)->exists()) {
                $errors[] = "Baris " . ($index + 2) . ": NIK '{$nik}' sudah terdaftar.";
                continue;
            }

            if ($nuptk && Employee::where('nuptk', $nuptk)->exists()) {
                $errors[] = "Baris " . ($index + 2) . ": NUPTK '{$nuptk}' sudah terdaftar.";
                continue;
            }

            if ($zkteco_uid) {
                // Check if ID ZKTeco is already taken by another employee (as string check)
                $exists = Employee::where('zkteco_uid', $zkteco_uid)->exists();
                if ($exists) {
                    $errors[] = "Baris " . ($index + 2) . ": ID ZKTeco '{$zkteco_uid}' sudah digunakan oleh pegawai lain.";
                    continue;
                }
            }

            if (strtolower($status) == 'active') {
                $status = 'Active';
            } elseif (strtolower($status) == 'leave') {
                $status = 'Leave';
            } else {
                $status = 'Inactive';
            }

            // Create teacher
            Employee::create([
                'front_title' => $front_title,
                'name' => $name,
                'back_title' => $back_title,
                'email' => $email,
                'employee_type_id' => $teacherType->id,
                'unit' => $unit,
                'gender' => $gender,
                'birth_place' => $birth_place,
                'birth_date' => $birth_date,
                'nik' => $nik,
                'niy' => $niy,
                'nuptk' => $nuptk,
                'no_ukg' => $no_ukg,
                'nrg' => $nrg,
                'pangkat_golongan' => $pangkat_golongan,
                'last_education' => $last_education,
                'major' => $major,
                'position' => $position,
                'additional_position' => $additional_position,
                'task_start_date' => $task_start_date,
                'employment_status' => $employment_status,
                'appointment_date' => $appointment_date,
                'last_sk_date' => $last_sk_date,
                'last_sk_number' => $last_sk_number,
                'work_period' => $work_period,
                'address' => $address,
                'phone' => $phone,
                'notes' => $notes,
                'zkteco_uid' => $zkteco_uid,
                'status' => $status,
            ]);

            $importedCount++;
        }

        if (count($errors) > 0) {
            return redirect()->back()
                ->with('success', "Impor selesai. Berhasil mengimpor {$importedCount} data guru.")
                ->with('import_errors', $errors);
        }

        return redirect()->back()->with('success', "Berhasil mengimpor {$importedCount} data guru!");
    }
}

