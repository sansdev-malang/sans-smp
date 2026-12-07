<x-mobile-layout title="Presensi & Uang Hadir" subtitle="Kalender Kehadiran & Cut-off Payroll" :backUrl="route('mobile.menu')">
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
        $inColorMap = [
            'rose' => 'text-rose-600 dark:text-rose-400 font-extrabold',
            'orange' => 'text-orange-600 dark:text-amber-400 font-extrabold',
            'emerald' => 'text-emerald-600 dark:text-emerald-400 font-extrabold',
            'slate' => 'text-slate-500 dark:text-zinc-400',
        ];
        $outColorMap = [
            'rose' => 'text-rose-600 dark:text-rose-400 font-extrabold',
            'slate' => 'text-slate-500 dark:text-zinc-400',
        ];
    @endphp

    <div class="p-4 space-y-3.5">
        @if($reports->isEmpty())
            <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/40 rounded-2xl p-6 text-center space-y-2">
                <i data-lucide="user-x" class="w-8 h-8 text-amber-600 mx-auto"></i>
                <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">Data Pegawai Belum Terhubung</h3>
                <p class="text-xs text-amber-700 dark:text-amber-400">Akun Anda belum ditautkan dengan data pegawai HRD.</p>
            </div>
        @else
            {{-- Total Card (DI ATAS) --}}
            <div class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-3xl p-4 text-white shadow-sm space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] text-emerald-100 uppercase tracking-wider font-semibold">Estimasi Uang Kehadiran</p>
                        <p class="text-2xl font-extrabold font-mono mt-0.5">Rp {{ number_format($cutoffBonus, 0, ',', '.') }}</p>
                        <p class="text-[11px] text-emerald-100 mt-0.5">{{ \Carbon\Carbon::parse($cutOffStart)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($cutOffEnd)->translatedFormat('d M Y') }}</p>
                    </div>
                    <a href="{{ route('bonus-reports.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                        data-nav-title="Presensi"
                        class="p-2 rounded-xl bg-white/15 text-white">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </a>
                </div>
                <div class="grid grid-cols-4 gap-1.5 pt-2 border-t border-white/15 text-center text-[11px]">
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Hadir</div>
                        <div class="font-bold font-mono">{{ $countHadir }} Hr</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Telat</div>
                        <div class="font-bold font-mono">{{ $countTelat }} Kali</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Izin</div>
                        <div class="font-bold font-mono">{{ $countIzin }} Hr</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Alpa</div>
                        <div class="font-bold font-mono">{{ $countAlfa }} Hr</div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Month Switcher (DI BAWAH ESTIMASI) --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5 flex items-center justify-between gap-2 shadow-xs">
            <a href="{{ $prevMonthUrl }}" data-nav-title="Presensi" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <form method="GET" action="{{ route('bonus-reports.index') }}" class="flex-1 text-center">
                <input type="month" name="month" value="{{ $month }}" data-loading-title="Presensi"
                    onchange="window.showMobilePageSkeleton?.('Presensi'); this.form.submit()"
                    class="w-full h-9 px-3 text-xs font-bold bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-slate-100 text-center">
            </form>
            <a href="{{ $nextMonthUrl }}" data-nav-title="Presensi" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>

        @if($reports->isNotEmpty())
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
                            $inColorKey = $d['check_in_color'] ?? (!empty($d['is_red_late']) ? 'rose' : (!empty($d['is_late']) ? 'orange' : ((!empty($d['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$d['check_in'])) ? 'emerald' : 'slate')));
                            $outColorKey = $d['check_out_color'] ?? (!empty($d['is_early_checkout']) ? 'rose' : 'slate');
                            $inClass = $inColorMap[$inColorKey] ?? $inColorMap['slate'];
                            $outClass = $outColorMap[$outColorKey] ?? $outColorMap['slate'];
                        @endphp
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-slate-100">{{ $cDate->translatedFormat('D, d M Y') }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">
                                    <span class="font-sans">{{ $d['status'] ?? '-' }}</span>
                                    &bull; Masuk <span class="{{ $inClass }}">{{ !empty($d['check_in']) ? substr($d['check_in'], 0, 5) : '-' }}</span>
                                    &bull; Pulang <span class="{{ $outClass }}">{{ !empty($d['check_out']) ? substr($d['check_out'], 0, 5) : '-' }}</span>
                                </p>
                            </div>
                            <span class="font-mono font-bold shrink-0 {{ $bVal > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $bVal > 0 ? '+Rp ' . number_format($bVal, 0, ',', '.') : 'Rp 0' }}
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
