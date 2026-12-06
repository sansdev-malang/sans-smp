<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ParentAnnouncement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ParentAnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $query = ParentAnnouncement::with('creator')
            ->orderByDesc('is_pinned')
            ->orderByDesc('publish_date')
            ->orderByDesc('id');

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $announcements = $query->paginate(12)->withQueryString();

        $activeYearIds = AcademicYear::where('is_active', true)->pluck('id');
        $classrooms = Classroom::where('is_active', true)
            ->when($activeYearIds->isNotEmpty(), fn ($q) => $q->whereIn('academic_year_id', $activeYearIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        $classroomMap = $classrooms->pluck('name', 'id');

        $stats = [
            'total' => ParentAnnouncement::count(),
            'active' => ParentAnnouncement::where('is_active', true)->count(),
            'targeted' => ParentAnnouncement::where('target_type', 'classrooms')->count(),
            'pinned' => ParentAnnouncement::where('is_pinned', true)->count(),
        ];

        return mobile_view('admin.parent-announcements.index', compact(
            'announcements',
            'classrooms',
            'classroomMap',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateAnnouncement($request);

        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('parent_announcements', 'public');
        }

        $validated['created_by'] = auth()->id();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_pinned'] = $request->boolean('is_pinned', false);
        $validated['publish_date'] = $request->filled('publish_date') ? $request->publish_date : now();
        $validated['target_classroom_ids'] = $validated['target_type'] === 'classrooms'
            ? array_values(array_map('intval', $validated['target_classroom_ids'] ?? []))
            : null;

        ParentAnnouncement::create($validated);

        return redirect()->route('parent-announcements.index')
            ->with('success', 'Pengumuman wali murid berhasil dipublikasikan.');
    }

    public function update(Request $request, $id)
    {
        $announcement = ParentAnnouncement::findOrFail($id);
        $validated = $this->validateAnnouncement($request);

        if ($request->hasFile('attachment')) {
            if ($announcement->attachment) {
                Storage::disk('public')->delete($announcement->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('parent_announcements', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_pinned'] = $request->boolean('is_pinned');
        if ($request->filled('publish_date')) {
            $validated['publish_date'] = $request->publish_date;
        }
        $validated['target_classroom_ids'] = $validated['target_type'] === 'classrooms'
            ? array_values(array_map('intval', $validated['target_classroom_ids'] ?? []))
            : null;

        $announcement->update($validated);

        return redirect()->route('parent-announcements.index')
            ->with('success', 'Pengumuman wali murid berhasil diperbarui.');
    }

    public function toggle($id)
    {
        $announcement = ParentAnnouncement::findOrFail($id);
        $announcement->update(['is_active' => !$announcement->is_active]);

        return redirect()->back()
            ->with('success', 'Status pengumuman berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $announcement = ParentAnnouncement::findOrFail($id);
        if ($announcement->attachment) {
            Storage::disk('public')->delete($announcement->attachment);
        }
        $announcement->delete();

        return redirect()->route('parent-announcements.index')
            ->with('success', 'Pengumuman wali murid berhasil dihapus.');
    }

    public function download($id)
    {
        $announcement = ParentAnnouncement::findOrFail($id);
        if (!$announcement->attachment || !Storage::disk('public')->exists($announcement->attachment)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        return Storage::disk('public')->download($announcement->attachment);
    }

    protected function validateAnnouncement(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|string|in:umum,akademik,kegiatan,keuangan,penting',
            'target_type' => 'required|string|in:all,classrooms',
            'target_classroom_ids' => 'required_if:target_type,classrooms|nullable|array|min:1',
            'target_classroom_ids.*' => 'integer|exists:classrooms,id',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:5120',
            'publish_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:publish_date',
        ], [
            'target_classroom_ids.required_if' => 'Pilih minimal satu kelas/rombel tujuan jika menargetkan rombel tertentu.',
            'target_classroom_ids.min' => 'Pilih minimal satu kelas/rombel tujuan.',
        ]);
    }
}
