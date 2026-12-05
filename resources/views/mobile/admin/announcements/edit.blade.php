<x-mobile-layout :title="'Edit Pengumuman'" :subtitle="$announcement->title" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        <form method="POST" action="{{ route('announcements.update', $announcement) }}" enctype="multipart/form-data"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 space-y-3.5 shadow-2xs">
            @csrf
            @method('PUT')
            <input type="text" name="title" value="{{ old('title', $announcement->title) }}" required placeholder="Judul Pengumuman"
                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
            <div class="grid grid-cols-2 gap-2">
                <select name="category" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    @foreach(['umum' => 'Umum', 'akademik' => 'Akademik', 'kepegawaian' => 'Kepegawaian', 'penting' => 'Penting'] as $cKey => $cLbl)
                        <option value="{{ $cKey }}" @selected(old('category', $announcement->category) === $cKey)>{{ $cLbl }}</option>
                    @endforeach
                </select>
                <select name="target_audience" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    @foreach(['all' => 'Semua Pegawai', 'teachers' => 'Guru & Pendidik', 'staff' => 'Staf'] as $tKey => $tLbl)
                        <option value="{{ $tKey }}" @selected(old('target_audience', $announcement->target_audience) === $tKey)>{{ $tLbl }}</option>
                    @endforeach
                </select>
            </div>
            <textarea name="content" rows="6" required class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">{{ old('content', strip_tags($announcement->content)) }}</textarea>
            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-500">
            <input type="hidden" name="is_active" value="{{ $announcement->is_active ? 1 : 0 }}">
            <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold">Simpan Perubahan</button>
        </form>
    </div>
</x-mobile-layout>
