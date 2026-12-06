<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDiploma;
use App\Models\EmployeeDocument;
use App\Services\FileOptimizerService;
use App\Services\HrdDocumentSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnitEmployeeDocumentController extends Controller
{
    public function __construct(
        protected FileOptimizerService $optimizer,
        protected HrdDocumentSyncService $hrdSync
    ) {}

    public function index(Request $request)
    {
        $activeTab = in_array($request->query('tab'), ['diploma', 'sk', 'other'], true)
            ? $request->query('tab')
            : 'diploma';

        $schoolUnit = config('app.school_unit');
        $query = Employee::with(['employeeType', 'diplomas', 'employeeDocuments'])->notMutatedOut();
        if ($schoolUnit) {
            $query->where('unit', $schoolUnit);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('niy', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        $employees = $query->orderBy('name')->get();
        $levels = EmployeeDiploma::LEVELS;

        return mobile_view('admin.employees.documents', compact('employees', 'levels', 'activeTab'));
    }

    public function store(Request $request)
    {
        $category = $request->input('category');
        if ($category === EmployeeDocument::CATEGORY_SK) {
            abort(403, 'Dokumen SK hanya dapat diunggah melalui HRD Pusat.');
        }

        $rules = [
            'employee_id' => 'required|integer|exists:employees,id',
            'category' => 'required|in:diploma,other',
            'level' => $category === 'diploma'
                ? ['required', Rule::in(array_keys(EmployeeDiploma::LEVELS))]
                : 'nullable|string',
            'title' => $category === 'diploma' ? 'nullable|string|max:255' : 'required|string|max:255',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:10',
            'diploma_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'file' => $category === 'other'
                ? 'required|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240'
                : 'required|file|mimes:pdf|mimetypes:application/pdf|extensions:pdf|max:10240',
        ];

        $validated = $request->validate($rules, [
            'title.required' => 'Judul dokumen wajib diisi.',
            'file.mimes' => $category === 'other' ? 'File harus berupa PDF atau Gambar (JPG/PNG/WebP).' : 'File Ijazah wajib berformat PDF (.pdf).',
            'file.mimetypes' => 'File Ijazah wajib berformat PDF (.pdf).',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $disk = Storage::disk('public');

        if ($category === 'diploma') {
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

            EmployeeDiploma::updateOrCreate(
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

            return redirect()->route('employees.documents.index', array_filter(['tab' => 'diploma', 'search' => $request->input('filter_search')]))
                ->with('success', "Ijazah PDF {$label} milik {$employee->name} berhasil diunggah & disinkronkan.");
        }

        $opt = $this->optimizer->optimizeAndStoreDocument(
            $request->file('file'),
            "employee-documents/{$employee->id}/other",
            $validated['title']
        );

        $doc = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'sync_uuid' => 'doc_' . Str::uuid(),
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
        ], $disk->path($opt['path']));

        return redirect()->route('employees.documents.index', array_filter(['tab' => 'other', 'search' => $request->input('filter_search')]))
            ->with('success', "Dokumen \"{$doc->title}\" milik {$employee->name} berhasil diunggah & disinkronkan.");
    }

    public function update(Request $request, EmployeeDocument $document)
    {
        if ($document->category === EmployeeDocument::CATEGORY_SK) {
            abort(403, 'Dokumen SK hanya dapat diubah melalui HRD Pusat.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $disk = Storage::disk('public');
        $filePath = $document->file_path;
        $origName = $document->original_filename;
        $mimeType = $document->mime_type;
        $fileSize = $document->file_size;
        $replacedAbsPath = null;

        if ($request->hasFile('file')) {
            if ($filePath && $disk->exists($filePath)) {
                $disk->delete($filePath);
            }
            $opt = $this->optimizer->optimizeAndStoreDocument(
                $request->file('file'),
                "employee-documents/{$document->employee_id}/other",
                $validated['title']
            );
            $filePath = $opt['path'];
            $origName = $opt['original_filename'];
            $mimeType = $opt['mime_type'];
            $fileSize = $opt['file_size'];
            $replacedAbsPath = $disk->path($filePath);
        }

        $document->update([
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'file_path' => $filePath,
            'original_filename' => $origName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_at' => $replacedAbsPath ? now() : $document->uploaded_at,
        ]);

        $employee = $document->employee;
        if ($employee) {
            $this->hrdSync->pushDocumentToHrd($employee, EmployeeDocument::CATEGORY_OTHER, [
                'sync_uuid' => $document->sync_uuid,
                'title' => $document->title,
                'notes' => $document->notes,
                'original_filename' => $document->original_filename,
            ], $replacedAbsPath);
        }

        return redirect()->route('employees.documents.index', array_filter(['tab' => 'other', 'search' => $request->input('filter_search')]))
            ->with('success', "Dokumen \"{$document->title}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, $id)
    {
        $category = $request->input('category', 'other');
        if ($category === EmployeeDocument::CATEGORY_SK) {
            abort(403, 'Dokumen SK hanya dapat dihapus melalui HRD Pusat.');
        }

        $disk = Storage::disk('public');

        if ($category === 'diploma') {
            $diploma = EmployeeDiploma::with('employee')->findOrFail($id);
            $emp = $diploma->employee;
            $level = $diploma->level;
            if ($diploma->file_path && $disk->exists($diploma->file_path)) {
                $disk->delete($diploma->file_path);
            }
            $diploma->delete();
            if ($emp) {
                $emp->touch();
                $this->hrdSync->deleteDocumentFromHrd($emp, 'diploma', null, $level);
            }
            return redirect()->route('employees.documents.index', array_filter(['tab' => 'diploma', 'search' => $request->input('filter_search')]))
                ->with('success', 'Berkas ijazah berhasil dihapus.');
        }

        $doc = EmployeeDocument::with('employee')->where('category', EmployeeDocument::CATEGORY_OTHER)->findOrFail($id);
        $emp = $doc->employee;
        $syncUuid = $doc->sync_uuid;
        if ($doc->file_path && $disk->exists($doc->file_path)) {
            $disk->delete($doc->file_path);
        }
        $doc->delete();
        if ($emp) {
            $this->hrdSync->deleteDocumentFromHrd($emp, EmployeeDocument::CATEGORY_OTHER, $syncUuid, null);
        }

        return redirect()->route('employees.documents.index', array_filter(['tab' => 'other', 'search' => $request->input('filter_search')]))
            ->with('success', 'Dokumen pegawai berhasil dihapus.');
    }

    public function download(Request $request, $category, $id)
    {
        $disk = Storage::disk('public');
        $inline = $request->boolean('preview');

        if ($category === 'diploma') {
            $diploma = EmployeeDiploma::with('employee')->findOrFail($id);
            if (! $diploma->file_path || ! $disk->exists($diploma->file_path)) {
                abort(404, 'File ijazah tidak ditemukan.');
            }
            $name = 'Ijazah_' . strtoupper($diploma->level) . '_' . Str::slug($diploma->employee?->name ?? 'pegawai', '_') . '.pdf';
            if ($inline) {
                return response()->file($disk->path($diploma->file_path), [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $name . '"',
                ]);
            }
            return response()->download($disk->path($diploma->file_path), $name);
        }

        $doc = EmployeeDocument::findOrFail($id);
        if (! $doc->file_path || ! $disk->exists($doc->file_path)) {
            abort(404, 'Berkas dokumen tidak ditemukan.');
        }
        $name = $doc->original_filename ?: basename($doc->file_path);
        if ($inline) {
            return response()->file($disk->path($doc->file_path), [
                'Content-Type' => $doc->mime_type ?: 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . addslashes($name) . '"',
            ]);
        }
        return response()->download($disk->path($doc->file_path), $name);
    }
}
