<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDiploma;
use App\Models\EmployeeDocument;
use App\Services\FileOptimizerService;
use App\Services\HrdDocumentSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MyDocumentController extends Controller
{
    public function __construct(
        protected FileOptimizerService $optimizer,
        protected HrdDocumentSyncService $hrdSync
    ) {}

    protected function resolveMyEmployee(): Employee
    {
        $user = Auth::user();
        if (! $user || ! $user->employee_id) {
            abort(403, 'Akun Anda belum terhubung dengan data pegawai.');
        }

        return Employee::with(['diplomas', 'employeeDocuments'])->findOrFail($user->employee_id);
    }

    public function index(Request $request)
    {
        $employee = $this->resolveMyEmployee();
        $activeTab = in_array($request->query('tab'), ['diploma', 'sk', 'other'], true)
            ? $request->query('tab')
            : 'diploma';

        $diplomas = $employee->diplomas->keyBy('level');
        $diplomaLevels = EmployeeDiploma::LEVELS;
        $skDocuments = $employee->employeeDocuments
            ->where('category', EmployeeDocument::CATEGORY_SK)
            ->sortByDesc('document_date')
            ->values();
        $otherDocuments = $employee->employeeDocuments
            ->where('category', EmployeeDocument::CATEGORY_OTHER)
            ->sortByDesc('created_at')
            ->values();

        return mobile_view('profile.documents', compact(
            'employee',
            'activeTab',
            'diplomas',
            'diplomaLevels',
            'skDocuments',
            'otherDocuments'
        ));
    }

    public function storeDiploma(Request $request)
    {
        $employee = $this->resolveMyEmployee();

        $validated = $request->validate([
            'level' => ['required', 'string', Rule::in(array_keys(EmployeeDiploma::LEVELS))],
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'extensions:pdf', 'max:10240'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'graduation_year' => ['nullable', 'string', 'max:10'],
            'diploma_number' => ['nullable', 'string', 'max:100'],
        ], [
            'level.required' => 'Jenjang ijazah wajib dipilih.',
            'file.required' => 'File PDF ijazah wajib dipilih.',
            'file.mimes' => 'Format file ijazah harus PDF (.pdf).',
            'file.mimetypes' => 'Format file ijazah harus PDF (.pdf).',
            'file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $disk = Storage::disk('public');
        $existing = EmployeeDiploma::where('employee_id', $employee->id)
            ->where('level', $validated['level'])
            ->first();

        if ($existing && $existing->file_path && $disk->exists($existing->file_path)) {
            $disk->delete($existing->file_path);
        }

        $opt = $this->optimizer->optimizeAndStoreDocument(
            $request->file('file'),
            "diplomas/{$employee->id}",
            $validated['level']
        );

        $diploma = EmployeeDiploma::updateOrCreate(
            ['employee_id' => $employee->id, 'level' => $validated['level']],
            [
                'institution_name' => $validated['institution_name'] ?? null,
                'graduation_year' => $validated['graduation_year'] ?? null,
                'diploma_number' => $validated['diploma_number'] ?? null,
                'file_path' => $opt['path'],
                'original_filename' => $opt['original_filename'],
                'file_size' => $opt['file_size'],
                'uploaded_at' => now(),
            ]
        );

        $employee->touch();

        $label = EmployeeDiploma::LEVELS[$validated['level']] ?? strtoupper($validated['level']);
        $this->hrdSync->pushDocumentToHrd($employee, 'diploma', [
            'sync_uuid' => 'dip_' . $employee->id . '_' . $validated['level'],
            'level' => $validated['level'],
            'title' => ($validated['institution_name'] ?? null) ?: $label,
            'institution_name' => $validated['institution_name'] ?? '',
            'graduation_year' => $validated['graduation_year'] ?? '',
            'diploma_number' => $validated['diploma_number'] ?? '',
            'document_number' => $validated['diploma_number'] ?? '',
            'original_filename' => $opt['original_filename'],
        ], $disk->path($opt['path']));

        return redirect()->route('my-documents.index', ['tab' => 'diploma'])
            ->with('success', "File PDF ijazah {$label} berhasil diunggah & disinkronkan.");
    }

    public function downloadDiploma(Request $request, string $level)
    {
        $employee = $this->resolveMyEmployee();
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

        return response()->download($absolutePath, $downloadName, ['Content-Type' => 'application/pdf']);
    }

    public function destroyDiploma(string $level)
    {
        $employee = $this->resolveMyEmployee();
        $diploma = $employee->diplomas()->where('level', $level)->firstOrFail();

        if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
            Storage::disk('public')->delete($diploma->file_path);
        }

        $label = $diploma->level_label;
        $diploma->delete();
        $employee->touch();

        $this->hrdSync->deleteDocumentFromHrd($employee, 'diploma', null, $level);

        return redirect()->route('my-documents.index', ['tab' => 'diploma'])
            ->with('success', "Berkas ijazah {$label} berhasil dihapus.");
    }

    public function storeOther(Request $request)
    {
        $employee = $this->resolveMyEmployee();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'title.required' => 'Judul dokumen wajib diisi.',
            'file.required' => 'File dokumen wajib dipilih.',
            'file.mimes' => 'Format file harus PDF atau Gambar (JPG/PNG/WebP).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $opt = $this->optimizer->optimizeAndStoreDocument(
            $request->file('file'),
            "employee-documents/{$employee->id}/other",
            $validated['title']
        );

        $syncUuid = 'doc_' . Str::uuid();
        $doc = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'sync_uuid' => $syncUuid,
            'category' => EmployeeDocument::CATEGORY_OTHER,
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'file_path' => $opt['path'],
            'original_filename' => $opt['original_filename'],
            'mime_type' => $opt['mime_type'],
            'file_size' => $opt['file_size'],
            'uploaded_by' => 'unit',
            'uploaded_at' => now(),
        ]);

        $this->hrdSync->pushDocumentToHrd($employee, EmployeeDocument::CATEGORY_OTHER, [
            'sync_uuid' => $doc->sync_uuid,
            'title' => $doc->title,
            'notes' => $doc->notes,
            'original_filename' => $doc->original_filename,
        ], Storage::disk('public')->path($opt['path']));

        return redirect()->route('my-documents.index', ['tab' => 'other'])
            ->with('success', "Dokumen \"{$doc->title}\" berhasil diunggah & disinkronkan.");
    }

    public function updateOther(Request $request, $id)
    {
        $employee = $this->resolveMyEmployee();
        $doc = EmployeeDocument::where('employee_id', $employee->id)
            ->where('category', EmployeeDocument::CATEGORY_OTHER)
            ->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $disk = Storage::disk('public');
        $filePath = $doc->file_path;
        $origName = $doc->original_filename;
        $mimeType = $doc->mime_type;
        $fileSize = $doc->file_size;
        $replacedAbsPath = null;

        if ($request->hasFile('file')) {
            if ($filePath && $disk->exists($filePath)) {
                $disk->delete($filePath);
            }
            $opt = $this->optimizer->optimizeAndStoreDocument(
                $request->file('file'),
                "employee-documents/{$employee->id}/other",
                $validated['title']
            );
            $filePath = $opt['path'];
            $origName = $opt['original_filename'];
            $mimeType = $opt['mime_type'];
            $fileSize = $opt['file_size'];
            $replacedAbsPath = $disk->path($filePath);
        }

        $doc->update([
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'file_path' => $filePath,
            'original_filename' => $origName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_at' => $replacedAbsPath ? now() : $doc->uploaded_at,
        ]);

        $this->hrdSync->pushDocumentToHrd($employee, EmployeeDocument::CATEGORY_OTHER, [
            'sync_uuid' => $doc->sync_uuid,
            'title' => $doc->title,
            'notes' => $doc->notes,
            'original_filename' => $doc->original_filename,
        ], $replacedAbsPath);

        return redirect()->route('my-documents.index', ['tab' => 'other'])
            ->with('success', "Dokumen \"{$doc->title}\" berhasil diperbarui.");
    }

    public function destroyOther($id)
    {
        $employee = $this->resolveMyEmployee();
        $doc = EmployeeDocument::where('employee_id', $employee->id)
            ->where('category', EmployeeDocument::CATEGORY_OTHER)
            ->findOrFail($id);

        if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
            Storage::disk('public')->delete($doc->file_path);
        }

        $syncUuid = $doc->sync_uuid;
        $title = $doc->title;
        $doc->delete();

        $this->hrdSync->deleteDocumentFromHrd($employee, EmployeeDocument::CATEGORY_OTHER, $syncUuid, null);

        return redirect()->route('my-documents.index', ['tab' => 'other'])
            ->with('success', "Dokumen \"{$title}\" berhasil dihapus.");
    }

    public function downloadDocument(Request $request, $id)
    {
        $employee = $this->resolveMyEmployee();
        $doc = EmployeeDocument::where('employee_id', $employee->id)->findOrFail($id);

        if (! Storage::disk('public')->exists($doc->file_path)) {
            return redirect()->back()->with('error', 'Berkas dokumen tidak ditemukan.');
        }

        $absolutePath = Storage::disk('public')->path($doc->file_path);
        $downloadName = $doc->original_filename ?: basename($doc->file_path);

        if ($request->boolean('preview')) {
            return response()->file($absolutePath, [
                'Content-Type' => $doc->mime_type ?: 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
            ]);
        }

        return response()->download($absolutePath, $downloadName);
    }
}
