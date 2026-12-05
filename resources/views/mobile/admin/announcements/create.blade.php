<x-mobile-layout :title="'Buat Pengumuman'" :subtitle="'Informasi Internal'" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        <form method="POST" action="{{ route('announcements.store') }}" enctype="multipart/form-data"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 space-y-3.5 shadow-2xs">
            @csrf
            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Judul Pengumuman"
                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
            <div class="grid grid-cols-2 gap-2">
                <select name="category" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="umum">Umum</option>
                    <option value="akademik">Akademik</option>
                    <option value="kepegawaian">Kepegawaian</option>
                    <option value="penting">Penting</option>
                </select>
                <select name="target_audience" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="all">Semua Pegawai</option>
                    <option value="teachers">Guru & Pendidik</option>
                    <option value="staff">Staf</option>
                </select>
            </div>
            <textarea name="content" rows="6" required placeholder="Tulis isi pengumuman..."
                      class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">{{ old('content') }}</textarea>
            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-500">
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold">Terbitkan Pengumuman</button>
        </form>
    </div>
</x-mobile-layout>
