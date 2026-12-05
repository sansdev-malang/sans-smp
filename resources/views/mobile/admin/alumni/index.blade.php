<x-mobile-layout :title="'Buku Induk Alumni'" :subtitle="$students->total() . ' lulusan'">
    <div class="p-4 space-y-4">

        <!-- HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-2">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Alumni SMP</span>
                <p class="text-2xl font-extrabold mt-0.5">{{ $students->total() }} Lulusan</p>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center text-[11px]">
                <div><span class="block text-[10px] text-emerald-100">Putra</span><strong>{{ $stats['male'] ?? 0 }}</strong></div>
                <div><span class="block text-[10px] text-emerald-100">Putri</span><strong>{{ $stats['female'] ?? 0 }}</strong></div>
                <div><span class="block text-[10px] text-emerald-100">Sekolah Lanjut</span><strong>{{ $stats['with_continued_school'] ?? 0 }}</strong></div>
            </div>
        </section>

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('alumni.index') }}" class="grid grid-cols-2 gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIS, ijazah..."
                   class="h-10 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            <select name="academic_year_id" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all">Semua T.A</option>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" @selected(request('academic_year_id') == $ay->id)>{{ $ay->name }}</option>
                @endforeach
            </select>
        </form>

        <!-- LIST -->
        <div class="space-y-2.5">
            @forelse($students as $alm)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-2 shadow-2xs">
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $alm->full_name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                            NIS {{ $alm->nis ?? '-' }} &bull; {{ $alm->graduation_year ? 'Lulus ' . $alm->graduation_year : ($alm->academicYear?->name ?? 'SMP') }}
                        </p>
                        @if($alm->continued_school)
                            <p class="text-[10px] text-[#009846] dark:text-emerald-400 mt-0.5 truncate">Lanjut: {{ $alm->continued_school }}</p>
                        @endif
                    </div>
                    <a href="{{ route('alumni.print', $alm->id) }}" target="_blank"
                       class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400 text-[11px] font-bold shrink-0">
                        Cetak
                    </a>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data alumni pada filter ini.
                </div>
            @endforelse
        </div>

        @if($students->hasPages())
            <div class="pt-2">{{ $students->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
