<x-mobile-layout :title="'Data Siswa'" :subtitle="($stats['total_active'] ?? $students->total()) . ' siswa aktif'">
    <div class="p-4 space-y-4">

        <!-- HERO STATS + ADD BUTTON -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Buku Induk Siswa SMP</span>
                    <p class="text-2xl font-extrabold mt-0.5">{{ $students->total() }} Siswa</p>
                </div>
                <a href="{{ route('students.create') }}" class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah
                </a>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Aktif</span><span class="text-sm font-extrabold">{{ $stats['total_active'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Laki-Laki</span><span class="text-sm font-extrabold">{{ $stats['male'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Perempuan</span><span class="text-sm font-extrabold">{{ $stats['female'] ?? '-' }}</span></div>
            </div>
        </section>

        <!-- SEARCH & CLASSROOM FILTER -->
        <form method="GET" action="{{ route('students.index') }}" class="space-y-2.5">
            <div class="flex gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIS, atau NISN..."
                       class="flex-1 h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="classroom_id" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Rombel</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected(request('classroom_id') == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="all" @selected(request('status', 'all') === 'all')>Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="lulus" @selected(request('status') === 'lulus')>Lulus</option>
                    <option value="mutasi" @selected(request('status') === 'mutasi')>Mutasi</option>
                </select>
            </div>
        </form>

        <!-- STUDENT CARDS -->
        <div class="space-y-2.5">
            @forelse($students as $st)
                <a href="{{ route('students.show', $st->id) }}"
                   class="flex items-center justify-between gap-3 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-2xs active:scale-[0.99] transition-transform">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($st->student_photo_url)
                            <img src="{{ $st->student_photo_url }}" alt="{{ $st->full_name }}" class="w-11 h-11 rounded-2xl object-cover shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-2xl {{ $st->gender === 'P' ? 'bg-rose-50 text-rose-600' : 'bg-[#009846]/12 text-[#009846]' }} font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ $st->avatar_initials ?? strtoupper(substr($st->full_name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                NIS {{ $st->nis ?? '-' }} &bull; {{ $st->classroom?->name ?? 'Belum ada rombel' }}
                            </p>
                        </div>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Tidak ada data siswa ditemukan.
                </div>
            @endforelse
        </div>

        @if($students->hasPages())
            <div class="pt-2">{{ $students->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
