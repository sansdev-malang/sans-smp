<x-mobile-layout :title="'Kualifikasi Guru'" :subtitle="$totalGuru . ' pendidik aktif'">
    <div class="p-4 space-y-4" data-ajax-scope>

        <!-- HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 grid grid-cols-4 gap-2 text-center">
            <div><span class="block text-[10px] text-emerald-100">Total</span><span class="text-base font-extrabold">{{ $totalGuru }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Putra</span><span class="text-base font-extrabold">{{ $guruMale }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Putri</span><span class="text-base font-extrabold">{{ $guruFemale }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Sertif.</span><span class="text-base font-extrabold">{{ $certifiedPercent }}%</span></div>
        </section>

        <!-- SEARCH -->
        <form method="GET" action="{{ route('teachers.index') }}" class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama guru, NUPTK, NIY..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($teachers as $t)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $t->name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                {{ $t->last_education ?? 'Pendidikan -' }} &bull; NUPTK {{ $t->nuptk ?? '-' }}
                            </p>
                        </div>
                        @if($t->is_certified ?? false)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-[#009846] shrink-0">Sertifikasi</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-zinc-800">
                        <span>{{ $t->position ?? 'Guru SMP' }}</span>
                        <span class="font-mono">NIY {{ $t->niy ?? '-' }}</span>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Tidak ada data guru.
                </div>
            @endforelse
        </div>

        @if($teachers->hasPages())
            <div class="pt-2">{{ $teachers->links() }}</div>
        @endif
        </div>
    </div>
</x-mobile-layout>
