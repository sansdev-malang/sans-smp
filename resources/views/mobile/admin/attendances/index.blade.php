<x-mobile-layout :title="'Data Kehadiran'" :subtitle="\Carbon\Carbon::parse($startDate)->translatedFormat('d M') . ' – ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y')">
    <div class="p-4 space-y-4">

        <!-- ACTION & FILTER BAR -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Filter Kehadiran</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $reports->count() }} pegawai ditampilkan</p>
                </div>
                <a href="{{ route('attendances.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                   class="h-9 px-3 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sinkron</span>
                </a>
            </div>

            <form method="GET" action="{{ route('attendances.index') }}" class="space-y-2">
                <div class="flex gap-2">
                    <input type="search" name="search" value="{{ request('search', $search) }}" placeholder="Cari nama pegawai..."
                           class="flex-1 h-10 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <button type="submit" class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0">Cari</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="month" name="month" value="{{ request('month', $month) }}" onchange="this.form.submit()"
                           class="h-10 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <select name="position" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">Semua Jabatan</option>
                        @foreach($positions ?? [] as $pos)
                            <option value="{{ $pos }}" @selected(($position ?? '') === $pos)>{{ $pos }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </section>

        <!-- EMPLOYEE CARDS -->
        <div class="space-y-3" x-data="{ detailReport: null }">
            @forelse($reports as $report)
                @php
                    $emp = $report['employee'] ?? [];
                    $summary = $report['summary'] ?? [];
                    $presentCnt = $summary['present'] ?? ($summary['hadir'] ?? collect($report['daily_details'] ?? [])->where('status', 'Hadir')->count());
                    $lateCnt = $summary['late'] ?? collect($report['daily_details'] ?? [])->where('is_late', true)->count();
                    $leaveCnt = $summary['leave'] ?? ($summary['izin'] ?? collect($report['daily_details'] ?? [])->where('status', 'Cuti/Izin')->count());
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3"
                     @click='detailReport = @json($report)'>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $emp['name'] ?? 'Pegawai' }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $emp['position'] ?? ($emp['subject_position'] ?? '-') }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold font-mono shrink-0">
                            Rp {{ number_format($report['total_bonus_nominal'] ?? 0, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800 text-center text-xs">
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Hadir</span>
                            <strong class="text-[#009846]">{{ $presentCnt }}</strong>
                        </div>
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Telat</span>
                            <strong class="text-amber-600">{{ $lateCnt }}</strong>
                        </div>
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Izin/Cuti</span>
                            <strong class="text-sky-600">{{ $leaveCnt }}</strong>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data kehadiran periode ini.
                </div>
            @endforelse

            <!-- DETAIL DAILY SHEET -->
            <div x-show="detailReport !== null" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="detailReport = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[82vh] overflow-y-auto space-y-3">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="detailReport?.employee?.name || 'Detail Kehadiran'"></h3>
                        <button type="button" @click="detailReport = null" class="text-xs font-bold text-slate-400">Tutup</button>
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="(det, dKey) in (detailReport?.daily_details || {})" :key="dKey">
                            <div class="flex items-center justify-between px-3 py-2 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-xs">
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-white" x-text="dKey"></span>
                                    <span class="block text-[10px] text-slate-400" x-text="(det.check_in || '-') + ' s/d ' + (det.check_out || '-')"></span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#009846]/12 text-[#009846]" x-text="det.status || '-'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
