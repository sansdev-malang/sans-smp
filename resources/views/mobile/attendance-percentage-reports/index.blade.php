<x-mobile-layout title="Persentase Kehadiran" subtitle="Evaluasi Disiplin Pegawai HRD" :backUrl="route('mobile.menu')">
    @php
        $unitAvg = $unitAveragePercentage ?? ($summary['unit_average_percentage'] ?? ($reports->isNotEmpty() ? round($reports->avg('percentage'), 1) : 0));
    @endphp
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ zone: 'all', selectedReport: null }">

        {{-- Hero Avg & Sync --}}
        <div data-ajax-sync="hero" class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-3xl p-4 text-white shadow-sm space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] text-emerald-100 uppercase tracking-wider font-semibold">Rata-rata Kehadiran Unit</p>
                    <p class="text-3xl font-extrabold font-mono mt-0.5">{{ $unitAvg }}%</p>
                    <p class="text-[11px] text-emerald-100 mt-0.5">{{ $countTotal }} Pegawai &bull; Terlambat: {{ $lateAnalysis['total_late_events'] ?? 0 }}x</p>
                </div>
                <a href="{{ route('attendance-percentage-reports.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                    class="px-3 py-1.5 rounded-xl bg-white/15 text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sinkron</span>
                </a>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center text-[11px]">
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Aman &ge;95%</div>
                    <div class="font-bold font-mono">{{ $countGreen }} org</div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Waspada 90-94%</div>
                    <div class="font-bold font-mono">{{ $countYellow }} org</div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Kritis &lt;90%</div>
                    <div class="font-bold font-mono">{{ $countRed }} org</div>
                </div>
            </div>
        </div>

        @php
            \Carbon\Carbon::setLocale('id');
            $pctDate = \Carbon\Carbon::parse($month . '-01');
            $pctQuery = array_filter(['search' => request('search')], fn ($v) => $v !== null && $v !== '');
        @endphp

        {{-- Period Stepper --}}
        <div data-ajax-sync="stepper">
            @include('mobile.partials.period-stepper', [
                'label' => $pctDate->translatedFormat('F Y'),
                'subtitle' => 'Periode Evaluasi ' . $month,
                'prevUrl' => route('attendance-percentage-reports.index', array_merge($pctQuery, ['month' => $prevMonth])),
                'nextUrl' => route('attendance-percentage-reports.index', array_merge($pctQuery, ['month' => $nextMonth])),
            ])
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('attendance-percentage-reports.index') }}" class="flex items-center gap-2">
            <div data-ajax-sync="month-hidden" class="hidden"><input type="hidden" name="month" value="{{ $month }}"></div>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIY pegawai..."
                    class="w-full h-11 pl-10 pr-3.5 text-xs font-medium rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        {{-- Zone Filter Chips --}}
        <div data-ajax-sync="zone-chips" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            <button type="button" @click="zone = 'all'"
                :class="zone === 'all' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                Semua ({{ $countTotal }})
            </button>
            <button type="button" @click="zone = 'green'"
                :class="zone === 'green' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                Aman ({{ $countGreen }})
            </button>
            <button type="button" @click="zone = 'yellow'"
                :class="zone === 'yellow' ? 'bg-amber-500 text-white' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                Waspada ({{ $countYellow }})
            </button>
            <button type="button" @click="zone = 'red'"
                :class="zone === 'red' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                Kritis ({{ $countRed }})
            </button>
        </div>

        {{-- Employee Attendance Cards --}}
        <div data-ajax-results class="space-y-2">
        <div class="space-y-2">
            @forelse($reports as $rep)
                @php $pct = $rep['percentage']; @endphp
                <button type="button"
                    @click="selectedReport = @js($rep)"
                    x-show="zone === 'all' || (zone === 'green' && {{ $pct }} >= 95) || (zone === 'yellow' && {{ $pct }} >= 90 && {{ $pct }} < 95) || (zone === 'red' && {{ $pct }} < 90)"
                    class="w-full text-left bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2 cursor-pointer">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $rep['employee']['name'] }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $rep['employee']['position'] ?? $rep['employee']['subject_position'] ?? 'Pegawai' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs font-extrabold font-mono shrink-0 {{ $pct >= 95 ? 'bg-emerald-50 text-emerald-700' : ($pct >= 90 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                            {{ $pct }}%
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-[10px] text-slate-500 flex-wrap">
                        <span>Hadir: <strong class="text-emerald-600">{{ $rep['total_present'] }}/{{ $rep['total_work_days'] }}</strong></span>
                        @if($rep['total_sakit'] > 0) <span>Sakit: {{ $rep['total_sakit'] }}</span> @endif
                        @if($rep['total_izin'] > 0) <span>Izin: {{ $rep['total_izin'] }}</span> @endif
                        @if($rep['total_cuti'] > 0) <span>Cuti: {{ $rep['total_cuti'] }}</span> @endif
                        @if($rep['total_absent'] > 0) <span class="text-rose-600 font-bold">Alpa: {{ $rep['total_absent'] }}</span> @endif
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Tidak ada data pegawai pada kriteria ini.
                </div>
            @endforelse
        </div>
        </div>

        {{-- Detail Bottom Sheet --}}
        <div x-show="selectedReport" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="selectedReport = null" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[82vh] flex flex-col overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="selectedReport?.employee?.name"></h3>
                        <p class="text-[11px] font-mono text-[#009846] font-bold" x-text="(selectedReport?.percentage || 0) + '% • Hadir ' + (selectedReport?.total_present || 0) + '/' + (selectedReport?.total_work_days || 0) + ' hari'"></p>
                    </div>
                    <button type="button" @click="selectedReport = null" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="p-4 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <template x-for="(day, idx) in (selectedReport?.day_details || [])" :key="idx">
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800 dark:text-slate-100" x-text="day.date"></p>
                                <p class="text-[11px] text-slate-500" x-text="(day.in_time || '-') + ' s/d ' + (day.out_time || '-')"></p>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 shrink-0" x-text="day.label"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
