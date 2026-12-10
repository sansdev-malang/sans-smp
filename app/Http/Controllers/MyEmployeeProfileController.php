<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDiploma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class MyEmployeeProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            return redirect()->back()->with('error', 'Akun Anda belum dihubungkan dengan data pegawai.');
        }

        $employee = Employee::with(['employeeType', 'diplomas'])->findOrFail($user->employee_id);
        $diplomas = $employee->diplomas->keyBy('level');
        $diplomaLevels = EmployeeDiploma::LEVELS;

        return mobile_view('profile.employee', compact('employee', 'diplomas', 'diplomaLevels'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            return redirect()->back()->with('error', 'Akun Anda belum dihubungkan dengan data pegawai.');
        }

        $employee = Employee::findOrFail($user->employee_id);

                $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'front_title.max' => 'Gelar depan tidak boleh lebih dari 50 karakter.',
            'back_title.max' => 'Gelar belakang tidak boleh lebih dari 50 karakter.',
            'birth_place.max' => 'Tempat lahir terlalu panjang (maks. 255 karakter).',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'address.max' => 'Alamat terlalu panjang (maks. 255 karakter).',
            'phone.max' => 'Nomor HP tidak boleh lebih dari 20 karakter.',
            'nik.max' => 'NIK tidak boleh lebih dari 255 karakter.',
            'niy.max' => 'NIY tidak boleh lebih dari 255 karakter.',
            'nuptk.max' => 'NUPTK tidak boleh lebih dari 255 karakter.',
            'no_ukg.max' => 'No UKG tidak boleh lebih dari 255 karakter.',
            'nrg.max' => 'NRG tidak boleh lebih dari 255 karakter.',
            'last_education.max' => 'Pendidikan terakhir terlalu panjang.',
            'major.max' => 'Jurusan terlalu panjang.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2MB.',
        ];

        $validated = $request->validate([
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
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
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
        ], $messages);

        if ($photoPath = $this->storeEmployeePhoto($request, $employee)) {
            $validated['photo'] = $photoPath;
        }

        $employee->update($validated);

        // Sync with associated User account
        if ($employee->user) {
            $employee->user->updateQuietly([
                'name' => $employee->raw_name,
                'email' => $employee->email,
            ]);
        }

        return redirect()->route('my-employee-profile.edit')->with('success', 'Profil pegawai berhasil diperbarui.');
    }

    /**
     * Quick-update employee profile photo directly from mobile profile card.
     */
    public function updatePhoto(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            return redirect()->back()->with('error', 'Akun Anda belum dihubungkan dengan data pegawai.');
        }

        $request->validate([
            'photo' => 'required|image|max:2048',
        ], [
            'photo.required' => 'Pilih file foto terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2MB.',
        ]);

        $employee = Employee::findOrFail($user->employee_id);
        if ($photoPath = $this->storeEmployeePhoto($request, $employee)) {
            $employee->update(['photo' => $photoPath]);
        }

        return redirect()->back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    protected function storeEmployeePhoto(Request $request, Employee $employee): ?string
    {
        if (!$request->hasFile('photo')) {
            return null;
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

        if ($employee->photo && file_exists(storage_path('app/public/' . $employee->photo))) {
            unlink(storage_path('app/public/' . $employee->photo));
        }

        return $filename;
    }

    /**
     * Unggah / perbarui berkas ijazah PDF pegawai per jenjang (SD - S3).
     */
    public function storeDiploma(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            return redirect()->back()->with('error', 'Akun Anda belum dihubungkan dengan data pegawai.');
        }

        $employee = Employee::findOrFail($user->employee_id);

        $validated = $request->validate([
            'level' => ['required', 'string', Rule::in(array_keys(EmployeeDiploma::LEVELS))],
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'extensions:pdf', 'max:10240'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'graduation_year' => ['nullable', 'string', 'max:10'],
            'diploma_number' => ['nullable', 'string', 'max:100'],
        ], [
            'level.required' => 'Jenjang ijazah wajib dipilih.',
            'level.in' => 'Jenjang ijazah tidak valid.',
            'file.required' => 'File PDF ijazah wajib dipilih.',
            'file.mimes' => 'Format file ijazah harus PDF (.pdf).',
            'file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $existing = EmployeeDiploma::where('employee_id', $employee->id)
            ->where('level', $validated['level'])
            ->first();

        if ($existing && $existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
            Storage::disk('public')->delete($existing->file_path);
        }

        $file = $request->file('file');
        $filename = $validated['level'] . '_' . uniqid() . '.pdf';
        $storedPath = $file->storeAs("diplomas/{$employee->id}", $filename, 'public');

        EmployeeDiploma::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'level' => $validated['level'],
            ],
            [
                'institution_name' => $validated['institution_name'] ?? null,
                'graduation_year' => $validated['graduation_year'] ?? null,
                'diploma_number' => $validated['diploma_number'] ?? null,
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'uploaded_at' => now(),
            ]
        );

        $employee->touch();

        $label = EmployeeDiploma::LEVELS[$validated['level']] ?? strtoupper($validated['level']);

        return redirect()->route('my-employee-profile.edit')
            ->with('success', "File PDF ijazah {$label} berhasil diunggah.");
    }

    /**
     * Unduh / pratinjau berkas ijazah PDF milik pegawai login.
     */
    public function downloadDiploma(Request $request, string $level)
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            abort(403);
        }

        $employee = Employee::findOrFail($user->employee_id);
        $diploma = $employee->diplomas()->where('level', $level)->firstOrFail();

        if (! Storage::disk('public')->exists($diploma->file_path)) {
            return redirect()->back()->with('error', 'File ijazah tidak ditemukan di penyimpanan.');
        }

        $absolutePath = Storage::disk('public')->path($diploma->file_path);
        $downloadName = 'Ijazah_' . strtoupper($level) . '_' . Str::slug($employee->raw_name ?: $employee->name, '_') . '.pdf';

        if ($request->boolean('preview')) {
            return response()->file($absolutePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $downloadName . '"',
            ]);
        }

        return response()->download($absolutePath, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Hapus berkas ijazah PDF milik pegawai login.
     */
    public function destroyDiploma(string $level)
    {
        $user = Auth::user();
        if (!$user || !$user->employee_id) {
            return redirect()->back()->with('error', 'Akun Anda belum dihubungkan dengan data pegawai.');
        }

        $employee = Employee::findOrFail($user->employee_id);
        $diploma = $employee->diplomas()->where('level', $level)->firstOrFail();

        if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
            Storage::disk('public')->delete($diploma->file_path);
        }

        $label = $diploma->level_label;
        $diploma->delete();
        $employee->touch();

        return redirect()->route('my-employee-profile.edit')
            ->with('success', "Berkas ijazah {$label} berhasil dihapus.");
    }
}