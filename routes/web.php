<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeTypeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ZktecoDeviceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\ClassLevelController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SpmbCandidateController;
use App\Http\Controllers\PicketScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/login');
});

Route::view('/offline', 'errors.offline')->name('offline');
Route::get('/pwa-manifest', function () {
    $path = public_path('manifest.json');
    $data = file_exists($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    $themeParam = request()->query('theme');
    $cookieTheme = $_COOKIE['saans_theme'] ?? null;
    $isLight = ($themeParam === 'light') || ($themeParam === null && $cookieTheme === 'light');
    $isDark = ! $isLight;
    $data['background_color'] = $isDark ? '#0c0e12' : '#ffffff';
    $data['theme_color'] = $isDark ? '#0c0e12' : '#009846';
    return response()->json($data, 200, [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.manifest');

// Public Guest Book Kiosk Form
Route::get('/buku-tamu', [\App\Http\Controllers\GuestBookController::class, 'publicForm'])->name('buku-tamu.public');
Route::post('/buku-tamu', [\App\Http\Controllers\GuestBookController::class, 'publicSubmit'])->name('buku-tamu.submit');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');
Route::post('/dashboard/app-attendance', [DashboardController::class, 'submitAppAttendance'])->middleware(['auth', 'verified'])->name('dashboard.app-attendance');

// Academic Master & Student Management (English Resource Standard)
Route::middleware(['auth', 'verified', 'role:super_admin,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka'])->group(function () {
    // Academic Years (Tahun Ajaran)
    Route::post('academic-years/{id}/set-active', [AcademicYearController::class, 'setActive'])->name('academic-years.set-active');
    Route::match(['post', 'put', 'patch'], 'academic-years/{id}', [AcademicYearController::class, 'update'])->name('academic-years.update-custom');
    Route::match(['post', 'delete'], 'academic-years/{id}/delete', [AcademicYearController::class, 'destroy'])->name('academic-years.destroy-custom');
    Route::resource('academic-years', AcademicYearController::class);

    // Semesters (Semester)
    Route::post('semesters/{id}/set-active', [\App\Http\Controllers\SemesterController::class, 'setActive'])->name('semesters.set-active');
    Route::match(['post', 'put', 'patch'], 'semesters/{id}', [\App\Http\Controllers\SemesterController::class, 'update'])->name('semesters.update-custom');
    Route::match(['post', 'delete'], 'semesters/{id}/delete', [\App\Http\Controllers\SemesterController::class, 'destroy'])->name('semesters.destroy-custom');
    Route::resource('semesters', \App\Http\Controllers\SemesterController::class);

    // Class Levels (Tingkat Kelas)
    Route::resource('class-levels', ClassLevelController::class);

    // Classrooms (Rombongan Belajar)
    Route::get('/classrooms/{id}/students', [ClassroomController::class, 'students'])->name('classrooms.students');
    Route::resource('classrooms', ClassroomController::class);
    Route::get('/rombel', fn() => redirect()->route('classrooms.index'))->name('rombel');

    // Students (Data Siswa & Bulk Excel Import)
    Route::get('students/download-template', [StudentController::class, 'downloadTemplate'])->name('students.download-template');
    Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
    Route::get('students/export/excel', [StudentController::class, 'exportExcel'])->name('students.export.excel');
    Route::get('students/export/pdf', [StudentController::class, 'exportPdf'])->name('students.export.pdf');
    Route::get('students/print', [StudentController::class, 'print'])->name('students.print');
    Route::get('students/{id}/export-dossier-pdf', [StudentController::class, 'dossierPdf'])->name('students.dossier.pdf');
    Route::get('students/{id}/export-dossier-excel', [StudentController::class, 'dossierExcel'])->name('students.dossier.excel');
    Route::get('students/{id}/print-dossier', [StudentController::class, 'dossierPrint'])->name('students.dossier.print');
    Route::resource('students', StudentController::class);
    Route::get('/siswa', fn() => redirect()->route('students.index'))->name('siswa');

    // Student & Classroom Distribution Report (Rekapitulasi Rombel & Kesiswaan - Sheet 2 TU)
    Route::get('student-reports', [\App\Http\Controllers\StudentReportController::class, 'index'])->name('student-reports.index');
    Route::get('student-reports/print', [\App\Http\Controllers\StudentReportController::class, 'print'])->name('student-reports.print');
    Route::get('student-reports/export', [\App\Http\Controllers\StudentReportController::class, 'export'])->name('student-reports.export');

    // Class Promotions & Graduation (Kenaikan Kelas & Kelulusan)
    Route::get('class-promotions', [\App\Http\Controllers\ClassPromotionController::class, 'index'])->name('promotions.index');
    Route::get('class-promotions/students', [\App\Http\Controllers\ClassPromotionController::class, 'getStudents'])->name('promotions.students');
    Route::post('class-promotions/process', [\App\Http\Controllers\ClassPromotionController::class, 'promote'])->name('promotions.process');
    Route::post('class-promotions/graduate', [\App\Http\Controllers\ClassPromotionController::class, 'graduate'])->name('promotions.graduate');

    // Alumni & Graduation Ledger
    Route::get('alumni', [\App\Http\Controllers\AlumniController::class, 'index'])->name('alumni.index');
    Route::get('alumni/{id}', [\App\Http\Controllers\AlumniController::class, 'show'])->name('alumni.show');
    Route::get('alumni/{id}/print', [\App\Http\Controllers\AlumniController::class, 'print'])->name('alumni.print');
    Route::put('alumni/{id}', [\App\Http\Controllers\AlumniController::class, 'update'])->name('alumni.update');

    // Penugasan Pendidik & Wali Kelas (Homeroom & Staff Assignments)
    Route::post('homeroom-assignments/sync-classrooms', [\App\Http\Controllers\HomeroomAssignmentController::class, 'syncFromClassrooms'])->name('homeroom-assignments.sync-classrooms');
    Route::post('homeroom-assignments/{id}/toggle-status', [\App\Http\Controllers\HomeroomAssignmentController::class, 'toggleStatus'])->name('homeroom-assignments.toggle-status');
    Route::match(['post', 'put', 'patch'], 'homeroom-assignments/{id}', [\App\Http\Controllers\HomeroomAssignmentController::class, 'update'])->name('homeroom-assignments.update-custom');
    Route::match(['post', 'delete'], 'homeroom-assignments/{id}/delete', [\App\Http\Controllers\HomeroomAssignmentController::class, 'destroy'])->name('homeroom-assignments.destroy-custom');
    Route::resource('homeroom-assignments', \App\Http\Controllers\HomeroomAssignmentController::class);
    Route::get('/wali-kelas', fn() => redirect()->route('homeroom-assignments.index'))->name('wali-kelas');

    // Pengumuman Wali Murid (Portal Orang Tua)
    Route::get('parent-announcements', [\App\Http\Controllers\ParentAnnouncementController::class, 'index'])->name('parent-announcements.index');
    Route::post('parent-announcements', [\App\Http\Controllers\ParentAnnouncementController::class, 'store'])->name('parent-announcements.store');
    Route::put('parent-announcements/{id}', [\App\Http\Controllers\ParentAnnouncementController::class, 'update'])->name('parent-announcements.update');
    Route::post('parent-announcements/{id}/toggle', [\App\Http\Controllers\ParentAnnouncementController::class, 'toggle'])->name('parent-announcements.toggle');
    Route::delete('parent-announcements/{id}', [\App\Http\Controllers\ParentAnnouncementController::class, 'destroy'])->name('parent-announcements.destroy');
    Route::get('parent-announcements/{id}/download', [\App\Http\Controllers\ParentAnnouncementController::class, 'download'])->name('parent-announcements.download');

    // Arsip Dokumen Siswa (Student Archives)
    Route::get('student-archives', [\App\Http\Controllers\StudentArchiveController::class, 'index'])->name('student-archives.index');
    Route::post('student-archives', [\App\Http\Controllers\StudentArchiveController::class, 'store'])->name('student-archives.store');
    Route::delete('student-archives/{id}', [\App\Http\Controllers\StudentArchiveController::class, 'destroy'])->name('student-archives.destroy');
    Route::get('student-archives/{id}/download', [\App\Http\Controllers\StudentArchiveController::class, 'download'])->name('student-archives.download');
    Route::get('student-archives/export/excel', [\App\Http\Controllers\StudentArchiveController::class, 'exportExcel'])->name('student-archives.export.excel');
    Route::get('student-archives/print', [\App\Http\Controllers\StudentArchiveController::class, 'print'])->name('student-archives.print');
    Route::get('/arsip-siswa', fn() => redirect()->route('student-archives.index'))->name('arsip-siswa');
    Route::get('/arsip-murid', fn() => redirect()->route('student-archives.index'))->name('arsip-murid');

    // Buku Tamu Admin (Guest Books)
    Route::get('guest-books', [\App\Http\Controllers\GuestBookController::class, 'index'])->name('guest-books.index');
    Route::post('guest-books', [\App\Http\Controllers\GuestBookController::class, 'store'])->name('guest-books.store');
    Route::put('guest-books/{id}', [\App\Http\Controllers\GuestBookController::class, 'update'])->name('guest-books.update');
    Route::delete('guest-books/{id}', [\App\Http\Controllers\GuestBookController::class, 'destroy'])->name('guest-books.destroy');
    Route::get('guest-books/export/excel', [\App\Http\Controllers\GuestBookController::class, 'exportExcel'])->name('guest-books.export.excel');
    Route::get('guest-books/download-pdf', [\App\Http\Controllers\GuestBookController::class, 'downloadPdf'])->name('guest-books.download.pdf');
    Route::get('guest-books/print', [\App\Http\Controllers\GuestBookController::class, 'print'])->name('guest-books.print');

    // Kelola Kategori Buku Tamu
    Route::post('guest-books/categories', [\App\Http\Controllers\GuestBookCategoryController::class, 'store'])->name('guest-books.categories.store');
    Route::put('guest-books/categories/{id}', [\App\Http\Controllers\GuestBookCategoryController::class, 'update'])->name('guest-books.categories.update');
    Route::delete('guest-books/categories/{id}', [\App\Http\Controllers\GuestBookCategoryController::class, 'destroy'])->name('guest-books.categories.destroy');
    Route::post('guest-books/categories/{id}/toggle', [\App\Http\Controllers\GuestBookCategoryController::class, 'toggleActive'])->name('guest-books.categories.toggle');
});

// Presensi Siswa, Izin Siswa, Digital Pickup & Berkas Guru (Dapat Diakses Admin & Pendidik)
Route::middleware(['auth', 'verified', 'role:super_admin,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka,employee,guru,wali_kelas'])->group(function () {
    // Presensi Siswa (Student Attendance)
    Route::get('student-attendances', [\App\Http\Controllers\StudentAttendanceController::class, 'index'])->name('student-attendances.index');
    Route::post('student-attendances', [\App\Http\Controllers\StudentAttendanceController::class, 'store'])->name('student-attendances.store');
    Route::get('student-attendances/export/excel', [\App\Http\Controllers\StudentAttendanceController::class, 'exportMonthlyExcel'])->name('student-attendances.export.excel');
    Route::get('student-attendances/print', [\App\Http\Controllers\StudentAttendanceController::class, 'printMonthly'])->name('student-attendances.print');
    Route::get('/absensi-murid', fn() => redirect()->route('student-attendances.index'))->name('absensi-murid');
    Route::get('/presensi-siswa', fn() => redirect()->route('student-attendances.index'))->name('presensi-siswa');

    // Izin Siswa Digital (Pengajuan dari Portal Wali Murid)
    Route::get('student-permits', [\App\Http\Controllers\StudentPermitController::class, 'index'])->name('student-permits.index');
    Route::post('student-permits/{id}/approve', [\App\Http\Controllers\StudentPermitController::class, 'approve'])->name('student-permits.approve');
    Route::post('student-permits/{id}/reject', [\App\Http\Controllers\StudentPermitController::class, 'reject'])->name('student-permits.reject');

    // Digital Pickup (Monitoring, Panggilan Speaker, dan Konfirmasi Manual)
    Route::get('digital-pickups', [\App\Http\Controllers\DigitalPickupController::class, 'index'])->name('digital-pickups.index');
    Route::post('digital-pickups', [\App\Http\Controllers\DigitalPickupController::class, 'store'])->name('digital-pickups.store');
    Route::post('digital-pickups/quick-action', [\App\Http\Controllers\DigitalPickupController::class, 'quickAction'])->name('digital-pickups.quick-action');
    Route::post('digital-pickups/{id}/call', [\App\Http\Controllers\DigitalPickupController::class, 'call'])->name('digital-pickups.call');
    Route::post('digital-pickups/{id}/complete', [\App\Http\Controllers\DigitalPickupController::class, 'complete'])->name('digital-pickups.complete');
    Route::post('digital-pickups/{id}/update', [\App\Http\Controllers\DigitalPickupController::class, 'update'])->name('digital-pickups.update');
    Route::post('digital-pickups/{id}/reset-status', [\App\Http\Controllers\DigitalPickupController::class, 'resetStatus'])->name('digital-pickups.reset-status');
    Route::post('digital-pickups/{id}/cancel', [\App\Http\Controllers\DigitalPickupController::class, 'cancel'])->name('digital-pickups.cancel');
    Route::post('digital-pickups/toggle-speaker', [\App\Http\Controllers\DigitalPickupController::class, 'toggleSpeaker'])->name('digital-pickups.toggle-speaker');

    // Berkas Dokumen Guru & Pendidik (Teacher Documents)
    Route::get('teacher-documents', [\App\Http\Controllers\TeacherDocumentController::class, 'index'])->name('teacher-documents.index');
    Route::post('teacher-documents', [\App\Http\Controllers\TeacherDocumentController::class, 'store'])->name('teacher-documents.store');
    Route::put('teacher-documents/{id}', [\App\Http\Controllers\TeacherDocumentController::class, 'update'])->name('teacher-documents.update');
    Route::patch('teacher-documents/{id}/status', [\App\Http\Controllers\TeacherDocumentController::class, 'updateStatus'])->name('teacher-documents.update-status');
    Route::delete('teacher-documents/{id}', [\App\Http\Controllers\TeacherDocumentController::class, 'destroy'])->name('teacher-documents.destroy');
    Route::get('teacher-documents/{id}/download', [\App\Http\Controllers\TeacherDocumentController::class, 'download'])->name('teacher-documents.download');
    Route::get('teacher-documents/export/excel', [\App\Http\Controllers\TeacherDocumentController::class, 'exportMatrixExcel'])->name('teacher-documents.export.excel');
    Route::get('teacher-documents/print', [\App\Http\Controllers\TeacherDocumentController::class, 'printMatrix'])->name('teacher-documents.print');
    Route::get('/berkas-guru', fn() => redirect()->route('teacher-documents.index'))->name('berkas-guru');
});

Route::get('/guru', fn() => redirect()->route('teachers.index'))->name('guru');

// Route Leave Actions
Route::post('/leaves/{id}/approve', [\App\Http\Controllers\LeaveRequestController::class, 'approve'])->middleware(['auth', 'verified', 'role:super_admin,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka'])->name('leaves.approve');
Route::post('/leaves/{id}/reject', [\App\Http\Controllers\LeaveRequestController::class, 'reject'])->middleware(['auth', 'verified', 'role:super_admin,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka'])->name('leaves.reject');


// Rekap & Hasil Rapor (1-Click SSO to SAANS Rapor)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/rapor', function () {
        $curUser = auth()->user();
        if (!$curUser || !$curUser->canAccessRapor()) {
            abort(403, 'Akses terbatas untuk Tenaga Pendidik dan Administrator.');
        }

        $ssoSecret = \App\Models\Setting::get('rapor_sso_secret', env('SSO_SECRET_KEY', 'sans_rapor_secret_sso_key_2026'));
        $raporUrl = \App\Models\Setting::get('rapor_url', env('SANS_RAPOR_URL', 'http://sans-rapor.test'));
        $isAdmin = in_array($curUser->role, ['super_admin', 'superadmin', 'admin_sd', 'admin_smp', 'admin_paud', 'kepala_sekolah', 'waka']);

        $ssoRole = $curUser->role;
        if ($curUser->hasRole('super_admin')) {
            $ssoRole = 'super_admin';
        } elseif ($curUser->hasRole('kepala_sekolah')) {
            $ssoRole = 'kepala_sekolah';
        } elseif ($curUser->isActiveHomeroomTeacher()) {
            $ssoRole = 'wali_kelas';
        }

        $ssoPayload = base64_encode(json_encode([
            'id' => $curUser->id,
            'name' => $curUser->name,
            'email' => $curUser->email,
            'employee_id' => $curUser->employee_id,
            'role' => $ssoRole ?? ($isAdmin ? 'super_admin' : 'wali_kelas'),
            'unit' => 'smp',
            'timestamp' => time(),
        ]));
        $ssoSig = hash_hmac('sha256', $ssoPayload, $ssoSecret);
        return redirect("{$raporUrl}/sso/login?data=" . urlencode($ssoPayload) . "&signature=" . urlencode($ssoSig));
    })->name('report-cards.index');

    // Data & Rekap Rapor Mengaji (Read-Only Portal & Cetak PDF)
    Route::get('/rekap-rapor-mengaji', [\App\Http\Controllers\RaporMengajiSummaryController::class, 'index'])->name('rekap-rapor-mengaji.index');

    Route::get('report-cards', fn() => redirect()->route('report-cards.index'));
    Route::get('report-cards/{any}', fn() => redirect()->route('report-cards.index'))->where('any', '.*');

    Route::get('/sso-hrd', function () {
        $curUser = auth()->user();
        if (!$curUser || !$curUser->canAccessPortalPimpinan()) {
            abort(403, 'Akses Portal Pimpinan hanya untuk Pimpinan, Kepala Sekolah, Waka, atau Manajemen.');
        }

        $ssoSecret = \App\Models\Setting::get('hrd_sso_secret', env('SSO_HRD_SECRET_KEY', 'sans_hrd_leadership_sso_2026'));
        $hrdUrl = rtrim(\App\Models\Setting::get('hrd_url', env('SANS_HRD_URL', env('HRD_URL', 'http://sans-hrd.test'))), '/');
        $ssoPayload = base64_encode(json_encode([
            'id' => $curUser->id,
            'name' => $curUser->name,
            'email' => $curUser->email,
            'employee_id' => $curUser->employee_id,
            'role' => $curUser->role,
            'unit' => 'smp',
            'timestamp' => time(),
        ]));
        $ssoSig = hash_hmac('sha256', $ssoPayload, $ssoSecret);

        return redirect("{$hrdUrl}/sso/login?data=" . urlencode($ssoPayload) . "&signature=" . urlencode($ssoSig));
    })->name('sso-hrd');

    Route::get('cbt-launcher', function () {
        $curUser = auth()->user();
        if (!$curUser || !$curUser->canAccessCbt()) {
            abort(403, 'Akses terbatas untuk Tenaga Pendidik (Guru) dan Administrator.');
        }

        $cbtUrl = \App\Models\Setting::get('cbt_url', env('SANS_CBT_URL', 'http://sans-cbt.test'));
        $cbtSecret = \App\Models\Setting::get('cbt_sso_secret', env('SSO_CBT_SECRET_KEY', 'sans_cbt_secret_sso_key_2026'));
        $isAdmin = in_array($curUser->role, ['super_admin', 'superadmin', 'admin_sd', 'admin_smp', 'admin_paud', 'kepala_sekolah', 'waka']);

        $ssoRole = $curUser->role;
        if ($curUser->hasRole('super_admin')) {
            $ssoRole = 'super_admin';
        } elseif ($curUser->hasRole('kepala_sekolah')) {
            $ssoRole = 'kepala_sekolah';
        } elseif ($curUser->isActiveHomeroomTeacher()) {
            $ssoRole = 'wali_kelas';
        } elseif ($curUser->isTeacher()) {
            $ssoRole = 'guru';
        }

        $ssoPayload = base64_encode(json_encode([
            'id' => $curUser->id,
            'name' => $curUser->name,
            'email' => $curUser->email,
            'employee_id' => $curUser->employee_id,
            'role' => $ssoRole ?? ($isAdmin ? 'super_admin' : 'guru'),
            'unit' => 'smp',
            'timestamp' => time(),
        ]));
        $ssoSig = hash_hmac('sha256', $ssoPayload, $cbtSecret);
        return redirect("{$cbtUrl}/sso/login?data=" . urlencode($ssoPayload) . "&signature=" . urlencode($ssoSig));
    })->name('cbt.launcher');
});

// SPMB Webhook Receiver (Real-time Push)
Route::post('/api/spmb-webhook', [\App\Http\Controllers\Api\SpmbWebhookController::class, 'handleWebhook'])->name('api.spmb-webhook');

Route::middleware(['auth', 'verified', 'role:super_admin'])->group(function () {
    Route::get('/settings', [SettingController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-spmb-connection', [SettingController::class, 'testSpmbConnection'])->name('spmb.test-connection');
    Route::post('/settings/test-rapor-connection', [SettingController::class, 'testRaporConnection'])->name('settings.test-rapor');
    Route::post('/settings/test-cbt-connection', [SettingController::class, 'testCbtConnection'])->name('settings.test-cbt');
    Route::resource('users', \App\Http\Controllers\UserController::class);
    Route::post('/impersonate/{id}', [\App\Http\Controllers\ImpersonateController::class, 'enter'])->whereNumber('id')->name('impersonate.start');
});

Route::middleware(['auth', 'verified', 'role:super_admin,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka'])->group(function () {

    // SPMB New Candidate Management
    Route::prefix('spmb')->name('spmb.')->group(function () {
        Route::get('/pendaftar', [SpmbCandidateController::class, 'index'])->name('candidates.index');
        Route::post('/pendaftar', [SpmbCandidateController::class, 'store'])->name('candidates.store');
        Route::get('/pendaftar/{id}', [SpmbCandidateController::class, 'show'])->name('candidates.show');
        Route::put('/pendaftar/{id}', [SpmbCandidateController::class, 'update'])->name('candidates.update');
        Route::delete('/pendaftar/{id}', [SpmbCandidateController::class, 'destroy'])->name('candidates.destroy');
        Route::post('/pendaftar/sync', [SpmbCandidateController::class, 'sync'])->name('candidates.sync');
        Route::get('/pendaftar/{id}/enroll-data', [SpmbCandidateController::class, 'getEnrollData'])->name('candidates.enroll-data');
        Route::post('/pendaftar/{id}/enroll', [SpmbCandidateController::class, 'enroll'])->name('candidates.enroll');
        Route::post('/pendaftar/{id}/unenroll', [SpmbCandidateController::class, 'unenroll'])->name('candidates.unenroll');
    });

    // New English singular based routes
    Route::get('teachers/download-template', [\App\Http\Controllers\TeacherController::class, 'downloadTemplate'])->name('teachers.download-template');
    Route::post('teachers/import', [\App\Http\Controllers\TeacherController::class, 'import'])->name('teachers.import');
    Route::resource('teachers', \App\Http\Controllers\TeacherController::class);

    Route::get('employees/download-template', [EmployeeController::class, 'downloadTemplate'])->name('employees.download-template');
    Route::post('employees/import', [EmployeeController::class, 'import'])->name('employees.import');
    Route::post('employees/generate-accounts', [EmployeeController::class, 'generateAccounts'])->name('employees.generate-accounts');
    Route::post('employees/{employee}/generate-account', [EmployeeController::class, 'generateSingleAccount'])->name('employees.generate-account');
    Route::post('employees/sync-cache', [EmployeeController::class, 'syncCache'])->name('employees.sync-cache');
    Route::get('employees/export/excel', [EmployeeController::class, 'exportExcel'])->name('employees.export.excel');
    Route::get('employees/export/pdf', [EmployeeController::class, 'exportPdf'])->name('employees.export.pdf');
    Route::get('employees/documents', [\App\Http\Controllers\UnitEmployeeDocumentController::class, 'index'])->name('employees.documents.index');
    Route::post('employees/documents', [\App\Http\Controllers\UnitEmployeeDocumentController::class, 'store'])->name('employees.documents.store');
    Route::put('employees/documents/{document}', [\App\Http\Controllers\UnitEmployeeDocumentController::class, 'update'])->name('employees.documents.update');
    Route::delete('employees/documents/{id}', [\App\Http\Controllers\UnitEmployeeDocumentController::class, 'destroy'])->name('employees.documents.destroy');
    Route::get('employees/documents/download/{category}/{id}', [\App\Http\Controllers\UnitEmployeeDocumentController::class, 'download'])->name('employees.documents.download');
    Route::resource('employees', EmployeeController::class);
    Route::resource('employee-types', EmployeeTypeController::class);
    Route::resource('leave-types', \App\Http\Controllers\LeaveTypeController::class);
    Route::resource('attendances', AttendanceController::class)->except(['index', 'show']);
    Route::resource('leaves', \App\Http\Controllers\LeaveRequestController::class);
    Route::resource('announcements', \App\Http\Controllers\AnnouncementController::class)->except(['index', 'show']);

    // Picket Schedule Admin Management
    Route::get('admin/picket-schedules', [PicketScheduleController::class, 'adminDashboard'])->name('picket-schedules.admin');
    Route::post('admin/picket-schedules/assignment', [PicketScheduleController::class, 'storeAssignment'])->name('picket-schedules.assignment.store');
    Route::delete('admin/picket-schedules/assignment/{id}', [PicketScheduleController::class, 'destroyAssignment'])->name('picket-schedules.assignment.destroy');
    Route::post('admin/picket-schedules/clone-year', [PicketScheduleController::class, 'clonePreviousYearSchedules'])->name('picket-schedules.clone-year');
    Route::post('admin/picket-schedules/areas', [PicketScheduleController::class, 'storeArea'])->name('picket-schedules.areas.store');
    Route::put('admin/picket-schedules/areas/{id}', [PicketScheduleController::class, 'updateArea'])->name('picket-schedules.areas.update');
    Route::delete('admin/picket-schedules/areas/{id}', [PicketScheduleController::class, 'destroyArea'])->name('picket-schedules.areas.destroy');
    Route::post('admin/picket-schedules/swap/{id}/approve-admin', [PicketScheduleController::class, 'approveSwapAdmin'])->name('picket-schedules.swap.approve-admin');
});

Route::middleware(['auth', 'verified', 'role:super_admin,employee,admin_sd,admin_paud,admin_smp,kepala_sekolah,waka'])->group(function () {
    Route::get('attendances', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('attendances/export', [\App\Http\Controllers\AttendanceController::class, 'export'])->name('attendances.export');
    Route::get('bonus-reports', [\App\Http\Controllers\BonusReportController::class, 'index'])->name('bonus-reports.index');
    Route::get('bonus-reports/export', [\App\Http\Controllers\BonusReportController::class, 'export'])->name('bonus-reports.export');
    Route::get('attendance-percentage-reports', [\App\Http\Controllers\AttendancePercentageReportController::class, 'index'])->name('attendance-percentage-reports.index');
    Route::get('my-attendance', [\App\Http\Controllers\MyAttendanceController::class, 'index'])->name('my-attendance');
    Route::resource('my-leaves', \App\Http\Controllers\MyLeaveRequestController::class);
    Route::get('announcements/{announcement}/download', [\App\Http\Controllers\AnnouncementController::class, 'download'])->name('announcements.download');
    Route::resource('announcements', \App\Http\Controllers\AnnouncementController::class)->only(['index', 'show']);

    // Picket Matrix, Swaps, & PDF
    Route::get('picket-schedules', [PicketScheduleController::class, 'index'])->name('picket-schedules.index');
    Route::get('picket-schedules/download', [PicketScheduleController::class, 'downloadPdf'])->name('picket-schedules.download');
    Route::post('picket-schedules/swap', [PicketScheduleController::class, 'requestSwap'])->name('picket-schedules.swap.request');
    Route::post('picket-schedules/swap/{id}/approve-target', [PicketScheduleController::class, 'approveSwapTarget'])->name('picket-schedules.swap.approve-target');
    Route::post('picket-schedules/swap/{id}/reject', [PicketScheduleController::class, 'rejectSwap'])->name('picket-schedules.swap.reject');

    Route::match(['GET', 'POST'], '/notifications/mark-all-read', function () {
        $user = auth()->user();
        if ($user) {
            // 1. Tandai semua database notification sebagai sudah dibaca
            $user->unreadNotifications->markAsRead();

            // 2. Simpan ID pengajuan cuti yang sudah terbaca ke tabel settings (permanen di DB, tidak hilang saat cache:clear)
            $recentLeaveIds = \App\Models\LeaveRequest::where('created_at', '>=', now()->subDays(7))->pluck('id')->toArray();
            $userSettingKey = 'read_leave_ids_' . $user->id;
            \App\Models\Setting::set($userSettingKey, json_encode($recentLeaveIds));
            \Illuminate\Support\Facades\Cache::forever($userSettingKey, $recentLeaveIds);
        }
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true]);
        }
        return redirect()->back();
    })->name('notifications.mark-all-read');

    Route::get('/notifications/{id}/read', function ($id) {
        $notification = auth()->user()->notifications()->find($id);
        if (!$notification) {
            return redirect()->back();
        }
        $notification->markAsRead();

        // Jika notifikasi pengumuman, periksa apakah pengumuman masih ada di database
        if (str_contains($notification->type, 'NewAnnouncementNotification')) {
            $annId = $notification->data['id'] ?? null;
            if (!$annId || !\App\Models\Announcement::where('id', $annId)->exists()) {
                $notification->delete(); // Hapus notifikasi yatim piatu
                return redirect()->route('announcements.index')->with('info', 'Pengumuman tersebut telah dihapus.');
            }
        }

        return redirect($notification->data['url'] ?? url('/dashboard'));
    })->name('notifications.read');

    // Employee HRD Evaluation Acknowledgement
    Route::post('employee-evaluations/{evaluation}/acknowledge', [\App\Http\Controllers\EmployeeEvaluationController::class, 'acknowledge'])->name('employee-evaluations.acknowledge');
});

// REST API for HRD Central Aggregator Integration
Route::middleware('hrd.api')->prefix('api/v1/hrd')->group(function () {
    Route::post('auth/verify', [\App\Http\Controllers\Api\HrdApiController::class, 'verify']);
    Route::get('employees', [\App\Http\Controllers\Api\HrdApiController::class, 'employees']);
    Route::get('employees/{id}/mutation-snapshot', [\App\Http\Controllers\Api\HrdApiController::class, 'mutationSnapshot']);
    Route::get('diplomas/{id}/download', [\App\Http\Controllers\Api\HrdApiController::class, 'downloadDiploma']);
    Route::get('documents/{id}/download', [\App\Http\Controllers\Api\HrdApiController::class, 'downloadEmployeeDocument']);
    Route::post('documents/from-hrd', [\App\Http\Controllers\Api\HrdApiController::class, 'storeDocumentFromHrd']);
    Route::post('documents/from-hrd/delete', [\App\Http\Controllers\Api\HrdApiController::class, 'deleteDocumentFromHrd']);
    Route::post('employees', [\App\Http\Controllers\Api\HrdApiController::class, 'store']);
    Route::post('employees/mutate-in', [\App\Http\Controllers\Api\HrdApiController::class, 'mutateIn']);
    Route::post('employees/{id}/mutate-out', [\App\Http\Controllers\Api\HrdApiController::class, 'mutateOut']);
    Route::put('employees/{id}', [\App\Http\Controllers\Api\HrdApiController::class, 'update']);
    Route::delete('employees/{id}', [\App\Http\Controllers\Api\HrdApiController::class, 'destroy']);
    Route::get('attendances', [\App\Http\Controllers\Api\HrdApiController::class, 'attendances']);
    Route::get('employee-types', [\App\Http\Controllers\Api\HrdApiController::class, 'employeeTypes']);
    Route::get('leave-types', [\App\Http\Controllers\Api\HrdApiController::class, 'leaveTypes']);

    // Shifts, schedules, holidays, bonuses, and leaves sync endpoints
    Route::post('sync/shifts', [\App\Http\Controllers\Api\HrdApiController::class, 'syncShifts']);
    Route::post('sync/schedules', [\App\Http\Controllers\Api\HrdApiController::class, 'syncSchedules']);
    Route::post('sync/holidays', [\App\Http\Controllers\Api\HrdApiController::class, 'syncHolidays']);
    Route::post('sync/bonus-schemas', [\App\Http\Controllers\Api\HrdApiController::class, 'syncBonusSchemas']);
    Route::post('sync/announcements', [\App\Http\Controllers\Api\HrdApiController::class, 'syncAnnouncements']);
    Route::post('sync/payslips', [\App\Http\Controllers\Api\HrdApiController::class, 'syncPayslip']);
    Route::post('sync/leave-types', [\App\Http\Controllers\Api\HrdApiController::class, 'syncLeaveType']);
    Route::post('sync/employee-evaluations', [\App\Http\Controllers\Api\HrdApiController::class, 'syncEmployeeEvaluations']);
    Route::get('leave-requests', [\App\Http\Controllers\Api\HrdApiController::class, 'leaveRequests']);
    Route::post('leave-requests/decision', [\App\Http\Controllers\Api\HrdApiController::class, 'leaveDecision']);
    Route::post('leave-requests/from-hrd', [\App\Http\Controllers\Api\HrdApiController::class, 'storeLeaveFromHrd']);
    Route::get('picket-assignments', [\App\Http\Controllers\Api\HrdApiController::class, 'picketAssignments']);
    Route::post('picket-schedules/assignments', [\App\Http\Controllers\Api\HrdApiController::class, 'storePicketAssignment']);
    Route::delete('picket-schedules/assignments/{id}', [\App\Http\Controllers\Api\HrdApiController::class, 'destroyPicketAssignment']);
    Route::post('picket-schedules/areas', [\App\Http\Controllers\Api\HrdApiController::class, 'storePicketArea']);
    Route::put('picket-schedules/areas/{id}', [\App\Http\Controllers\Api\HrdApiController::class, 'updatePicketArea']);
    Route::delete('picket-schedules/areas/{id}', [\App\Http\Controllers\Api\HrdApiController::class, 'destroyPicketArea']);
    Route::post('picket-schedules/swaps/{id}/decision', [\App\Http\Controllers\Api\HrdApiController::class, 'picketSwapDecision']);
    Route::get('online-users', [\App\Http\Controllers\Api\HrdApiController::class, 'onlineUsers']);
    Route::post('online-users/force-logout', [\App\Http\Controllers\Api\HrdApiController::class, 'forceLogoutSession']);
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::post('zkteco-devices/{zktecoDevice}/ping', [ZktecoDeviceController::class, 'ping'])->name('zkteco-devices.ping');
    Route::resource('zkteco-devices', ZktecoDeviceController::class);

    // System Logs
    Route::get('system-logs', [\App\Http\Controllers\SystemLogController::class, 'index'])->name('system-logs.index');
    Route::get('system-logs/download', [\App\Http\Controllers\SystemLogController::class, 'download'])->name('system-logs.download');
    Route::post('system-logs/clear', [\App\Http\Controllers\SystemLogController::class, 'clear'])->name('system-logs.clear');
    Route::delete('system-logs/delete', [\App\Http\Controllers\SystemLogController::class, 'destroy'])->name('system-logs.destroy');

    // Online Users Monitor (Super Admin only)
    Route::get('online-users', [\App\Http\Controllers\OnlineUserController::class, 'index'])->name('online-users.index');
    Route::post('online-users/force-logout', [\App\Http\Controllers\OnlineUserController::class, 'forceLogout'])->name('online-users.force-logout');
});

Route::get('/ui-mode/{mode}', function (\Illuminate\Http\Request $request, string $mode) {
    if (! in_array($mode, ['mobile', 'desktop'], true)) {
        abort(404);
    }

    set_ui_mode_cookie($mode, $request);

    $previous = url()->previous();
    $prevPath = $previous ? (string) parse_url($previous, PHP_URL_PATH) : '';
    if ($mode === 'desktop' && str_starts_with($prevPath, '/mobile-')) {
        return redirect(auth()->check() ? route('dashboard') : '/');
    }

    if ($previous && str_contains($previous, 'ui=')) {
        $parsed = parse_url($previous);
        parse_str($parsed['query'] ?? '', $qs);
        unset($qs['ui']);
        $cleanTarget = ($parsed['path'] ?? '/') . ($qs !== [] ? '?' . http_build_query($qs) : '');
        return redirect($cleanTarget);
    }

    return redirect()->back(fallback: '/');
})->name('ui-mode.switch');

Route::middleware('auth')->group(function () {
    Route::get('/mobile-menu', function () {
        if (function_exists('is_mobile_ui') && ! is_mobile_ui()) {
            return redirect()->route('dashboard');
        }

        return view('mobile.menu');
    })->name('mobile.menu');
    Route::match(['get', 'post'], '/impersonate/leave', [\App\Http\Controllers\ImpersonateController::class, 'leave'])->name('impersonate.leave');
    Route::get('/coming-soon', function () { return view('admin.coming-soon'); })->name('coming-soon');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/mobile-profile', [ProfileController::class, 'mobileIndex'])->name('mobile.profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// Slip Gaji
Route::middleware(['auth', 'verified', 'role:employee,kepala_sekolah,waka,pimpinan,manajemen,admin_sd,admin_paud,admin_smp,super_admin'])->group(function () {
    Route::get('payslips', [\App\Http\Controllers\PayslipController::class, 'index'])->name('payslips.index');
});

// Profil Pegawai (Normal User)
Route::middleware(['auth'])->group(function () {
    Route::get('/my-employee-profile', [App\Http\Controllers\MyEmployeeProfileController::class, 'edit'])->name('my-employee-profile.edit');
    Route::put('/my-employee-profile', [App\Http\Controllers\MyEmployeeProfileController::class, 'update'])->name('my-employee-profile.update');
    Route::post('/my-employee-profile/photo', [App\Http\Controllers\MyEmployeeProfileController::class, 'updatePhoto'])->name('my-employee-profile.photo');
    Route::post('/my-employee-profile/diplomas', [App\Http\Controllers\MyEmployeeProfileController::class, 'storeDiploma'])->name('my-employee-profile.diplomas.store');
    Route::get('/my-employee-profile/diplomas/{level}/download', [App\Http\Controllers\MyEmployeeProfileController::class, 'downloadDiploma'])->name('my-employee-profile.diplomas.download');
    Route::delete('/my-employee-profile/diplomas/{level}', [App\Http\Controllers\MyEmployeeProfileController::class, 'destroyDiploma'])->name('my-employee-profile.diplomas.destroy');

    // Dokumen Pegawai (Ijazah, SK read-only, Lainnya)
    Route::get('/dokumen-pegawai', [App\Http\Controllers\MyDocumentController::class, 'index'])->name('my-documents.index');
    Route::post('/dokumen-pegawai/diplomas', [App\Http\Controllers\MyDocumentController::class, 'storeDiploma'])->name('my-documents.diplomas.store');
    Route::get('/dokumen-pegawai/diplomas/{level}/download', [App\Http\Controllers\MyDocumentController::class, 'downloadDiploma'])->name('my-documents.diplomas.download');
    Route::delete('/dokumen-pegawai/diplomas/{level}', [App\Http\Controllers\MyDocumentController::class, 'destroyDiploma'])->name('my-documents.diplomas.destroy');
    Route::post('/dokumen-pegawai/other', [App\Http\Controllers\MyDocumentController::class, 'storeOther'])->name('my-documents.other.store');
    Route::put('/dokumen-pegawai/other/{id}', [App\Http\Controllers\MyDocumentController::class, 'updateOther'])->name('my-documents.other.update');
    Route::delete('/dokumen-pegawai/other/{id}', [App\Http\Controllers\MyDocumentController::class, 'destroyOther'])->name('my-documents.other.destroy');
    Route::get('/dokumen-pegawai/files/{id}/download', [App\Http\Controllers\MyDocumentController::class, 'downloadDocument'])->name('my-documents.download');
});
