<x-mobile-layout title="Uang Kehadiran Saya" subtitle="Kalender Kehadiran & Cut-off Payroll" :backUrl="route('mobile.menu')">
    @php
        \Carbon\Carbon::setLocale('id');
        $selectedMonth = \Carbon\Carbon::parse(($month ?? date('Y-m')) . '-01');
        $cutoffDateVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 26);
        $cutOffStart = $selectedMonth->copy()->subMonthNoOverflow()->setDay($cutoffDateVal + 1)->format('Y-m-d');
        $cutOffEnd = $selectedMonth->copy()->setDay($cutoffDateVal)->format('Y-m-d');
        $prevMonthUrl = route('bonus-reports.index', array_merge(request()->query(), ['month' => $selectedMonth->copy()->subMonthNoOverflow()->format('Y-m')]));
        $nextMonthUrl = route('bonus-reports.index', array_merge(request()->query(), ['month' => $selectedMonth->copy()->addMonthNoOverflow()->format('Y-m')]));
        $report = $reports->first();
        $dailyDetails = $report['daily_details'] ?? [];
        $cutoffBonus = 0; $countHadir = 0; $countTelat = 0; $countIzin = 0; $countAlfa = 0;
        $periodDays = [];
        foreach ($dailyDetails as $dateStr => $detail) {
            if ($dateStr >= $cutOffStart && $dateStr <= $cutOffEnd) {
                $cutoffBonus += $detail['calculated_bonus'] ?? 0;
                $st = $detail['status'] ?? '';
                if ($st === 'Hadir' || $st === 'Reward Libur' || !empty($detail['is_reward'])) {
                    if (!empty($detail['is_late'])) $countTelat++; else $countHadir++;
                } elseif (in_array($st, ['Izin', 'Sakit', 'Cuti'])) {
                    $countIzin++;
                } elseif (in_array($st, ['Alfa', 'Absent'])) {
                    $countAlfa++;
                }
                $periodDays[$dateStr] = $detail;
            }
        }
        krsort($periodDays);
    @endphp

    <div class="space-y-3.5">
        {{-- Month Switcher --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5 flex items-center justify-between gap-2 shadow-xs">
            <a href="{{ $prevMonthUrl }}" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <form method="GET" action="{{ route('bonus-reports.index') }}" class="flex-1 text-center">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                    class="h-9 px-3 text-xs font-bold bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-slate-100">
            </form>
            <a href="{{ $nextMonthUrl }}" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>

        @if($reports->isEmpty())
            <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/40 rounded-2xl p-6 text-center space-y-2">
                <i data-lucide="user-x" class="w-8 h-8 text-amber-600 mx-auto"></i>
                <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">Data Pegawai Belum Terhubung</h3>
                <p class="text-xs text-amber-700 dark:text-amber-400">Akun Anda belum ditautkan dengan data pegawai HRD.</p>
            </div>
        @else
            {{-- Total Card --}}
            <div class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-2xl p-4 text-white shadow-sm space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] text-emerald-100 uppercase tracking-wider font-semibold">Uang Kehadiran Periode Ini</p>
                        <p class="text-2xl font-extrabold font-mono mt-0.5">Rp {{ number_format($cutoffBonus, 0, ',', '.') }}</p>
                        <p class="text-[11px] text-emerald-100 mt-0.5">{{ \Carbon\Carbon::parse($cutOffStart)->format('d M') }} - {{ \Carbon\Carbon::parse($cutOffEnd)->format('d M Y') }}</p>
                    </div>
                    <a href="{{ route('bonus-reports.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                        class="p-2 rounded-xl bg-white/15 text-white">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </a>
                </div>
                <div class="grid grid-cols-4 gap-1.5 pt-2 border-t border-white/15 text-center text-[11px]">
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Hadir</div>
                        <div class="font-bold font-mono">{{ $countHadir }}</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Telat</div>
                        <div class="font-bold font-mono">{{ $countTelat }}</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Izin</div>
                        <div class="font-bold font-mono">{{ $countIzin }}</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Alpa</div>
                        <div class="font-bold font-mono">{{ $countAlfa }}</div>
                    </div>
                </div>
            </div>

            {{-- Export Quick Links --}}
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('bonus-reports.export', array_merge(request()->query(), ['format' => 'excel'])) }}"
                    class="h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-[#009846]"></i>
                    <span>Ekspor Excel</span>
                </a>
                <a href="{{ route('bonus-reports.export', array_merge(request()->query(), ['format' => 'pdf'])) }}"
                    class="h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-rose-500"></i>
                    <span>Unduh PDF</span>
                </a>
            </div>

            {{-- Daily History List --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-3.5 py-2.5 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Rincian Harian Periode Cut-off</h3>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($periodDays as $dStr => $d)
                        @php
                            $bVal = (float) ($d['calculated_bonus'] ?? 0);
                            $cDate = \Carbon\Carbon::parse($dStr);
                        @endphp
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-slate-100">{{ $cDate->translatedFormat('D, d M Y') }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $d['status'] ?? '-' }}
                                    @if(!empty($d['check_in'])) &bull; {{ substr($d['check_in'], 0, 5) }} @endif
                                    @if(!empty($d['is_late']) && !empty($d['late_minutes'])) &bull; <span class="text-amber-600">Telat {{ $d['late_minutes'] }}m</span> @endif
                                </p>
                            </div>
                            <span class="font-mono font-bold shrink-0 {{ $bVal > 0 ? 'text-[#009846] dark:text-emerald-400' : 'text-slate-400' }}">
                                Rp {{ number_format($bVal, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">Belum ada data kehadiran periode ini.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-mobile-layout>
