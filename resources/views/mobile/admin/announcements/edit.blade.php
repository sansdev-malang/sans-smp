<x-mobile-layout :title="'Edit Pengumuman'" :subtitle="$announcement->title" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        <form method="POST" action="{{ route('announcements.update', $announcement) }}" enctype="multipart/form-data"
              x-data="{ submitting: false }" @submit="submitting = true"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 space-y-4 shadow-2xs">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Judul Pengumuman</label>
                <input type="text" name="title" value="{{ old('title', $announcement->title) }}" required placeholder="Judul Pengumuman"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                @error('title') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Kategori</label>
                    <select name="category" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                        @foreach(['umum' => 'Umum', 'akademik' => 'Akademik', 'kepegawaian' => 'Kepegawaian', 'penting' => 'Penting'] as $cKey => $cLbl)
                            <option value="{{ $cKey }}" @selected(old('category', $announcement->category) === $cKey)>{{ $cLbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Target Penerima</label>
                    <select name="target_audience" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                        @foreach(['global' => 'Semua Pegawai', 'teacher' => 'Guru Saja', 'employee' => 'Staf (Non-Guru)', 'management' => 'Manajemen'] as $tKey => $tLbl)
                            <option value="{{ $tKey }}" @selected(old('target_audience', $announcement->target_audience) === $tKey)>{{ $tLbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Isi Pengumuman</label>
                <textarea name="content" rows="6" required
                          class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white leading-relaxed focus:outline-none focus:border-[#009846]">{{ old('content', html_entity_decode(strip_tags($announcement->content), ENT_QUOTES, 'UTF-8')) }}</textarea>
                @error('content') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Ganti Lampiran (Opsional)</label>
                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-[#009846]/10 file:text-[#009846] file:font-bold">
                @error('attachment') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            </div>

            <input type="hidden" name="is_active" value="{{ $announcement->is_active ? 1 : 0 }}">

            <button type="submit" :disabled="submitting"
                    class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold flex items-center justify-center gap-2 shadow-sm disabled:opacity-60 active:scale-[0.99] transition-all">
                <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="submitting" x-cloak></i>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
            </button>
        </form>
    </div>
</x-mobile-layout>
