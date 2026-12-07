@php
    \Carbon\Carbon::setLocale('id');
    $firstReport = $reports->first();
    $dailyDetails = $firstReport['daily_details'] ?? [];
    $empName = $firstReport['employee']['name'] ?? auth()->user()->name;
    $todayDateStr = date('Y-m-d');

    $cutoffDateVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 26);
    $selectedMonth = \Carbon\Carbon::parse(($month ?? date('Y-m')) . '-01');
    $cutOffStart = isset($startDate)
        ? \Carbon\Carbon::parse($startDate)->format('Y-m-d')
        : $selectedMonth->copy()->subMonthNoOverflow()->setDay($cutoffDateVal + 1)->format('Y-m-d');
    $cutOffEnd = isset($endDate)
        ? \Carbon\Carbon::parse($endDate)->format('Y-m-d')
        : $selectedMonth->copy()->setDay($cutoffDateVal)->format('Y-m-d');

    $prevMonthUrl = route('attendances.index', array_merge(request()->query(), ['month' => $selectedMonth->copy()->subMonthNoOverflow()->format('Y-m')]));
    $nextMonthUrl = route('attendances.index', array_merge(request()->query(), ['month' => $selectedMonth->copy()->addMonthNoOverflow()->format('Y-m')]));

    $cutoffDetails = collect($dailyDetails)
        ->filter(fn ($det, $dDate) => $dDate >= $cutOffStart && $dDate <= $cutOffEnd)
        ->sortKeysDesc();

    $hadirCount = $cutoffDetails->filter(fn ($det) => in_array($det['status'] ?? '', ['Hadir', 'Reward Libur'], true) || !empty($det['is_reward']))->count();
    $lateCount = $cutoffDetails->filter(fn ($det) => !empty($det['is_late']))->count();
    $alfaCount = $cutoffDetails->filter(fn ($det) => in_array($det['status'] ?? '', ['Alpa', 'Alfa', 'Absent'], true))->count();
    $bonusFromDetails = (float) $cutoffDetails->sum(fn ($det) => (float) ($det['calculated_bonus'] ?? ($det['bonus_nominal'] ?? 0)));
    $bonusTotal = $bonusFromDetails > 0 ? $bonusFromDetails : (float) ($firstReport['total_bonus_nominal'] ?? 0);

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

<x-mobile-layout :title="'Presensi'" :subtitle="$empName . ' • ' . \Carbon\Carbon::parse($cutOffStart)->translatedFormat('d M') . ' – ' . \Carbon\Carbon::parse($cutOffEnd)->translatedFormat('d M Y')">
    <div class="p-4 space-y-4" x-data="{ selectedDay: null }">

        <!-- SUMMARY HERO (ESTIMASI DI ATAS) -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Estimasi Uang Kehadiran</span>
                    <p class="text-2xl font-extrabold font-mono mt-1">Rp {{ number_format($bonusTotal, 0, ',', '.') }}</p>
                </div>
                <a href="{{ route('attendances.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                   data-nav-title="Presensi"
                   class="h-9 px-3 rounded-xl bg-white/15 border border-white/25 text-xs font-bold flex items-center gap-1.5 shrink-0">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sinkron
                </a>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-3 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Hadir</span><span class="text-sm font-extrabold">{{ $hadirCount }} Hr</span></div>
                <div><span class="block text-[10px] text-emerald-100">Terlambat</span><span class="text-sm font-extrabold">{{ $lateCount }} Kali</span></div>
                <div><span class="block text-[10px] text-emerald-100">Alpa</span><span class="text-sm font-extrabold">{{ $alfaCount }} Hr</span></div>
            </div>
        </section>

        <!-- MONTH FILTER (DI BAWAH ESTIMASI) -->
        <form method="GET" action="{{ route('attendances.index') }}"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 space-y-2.5 shadow-2xs">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode Cut-Off</span>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 text-right">
                    {{ \Carbon\Carbon::parse($cutOffStart)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($cutOffEnd)->translatedFormat('d M Y') }}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $prevMonthUrl }}" data-nav-title="Presensi"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0"
                   aria-label="Periode Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <input type="month" name="month" value="{{ request('month', $month) }}" data-loading-title="Presensi"
                       onchange="window.showMobilePageSkeleton?.('Presensi'); this.form.submit()"
                       class="flex-1 min-w-0 h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white text-center">
                <a href="{{ $nextMonthUrl }}" data-nav-title="Presensi"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0"
                   aria-label="Periode Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>
        </form>

        <!-- DAILY LOGS (SESUAI PERIODE CUT-OFF SAJA) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Rincian Harian</h3>
                <span class="text-[11px] text-slate-400">Tap tanggal untuk detail</span>
            </div>

            @forelse($cutoffDetails as $dDate => $det)
                @php
                    $cDate = \Carbon\Carbon::parse($dDate);
                    $isFuture = $dDate > $todayDateStr;
                    $isPicket = !empty($det['is_picket']) && !$isFuture;
                    $st = $isFuture && empty($det['check_in']) ? 'Terjadwal' : ($det['status'] ?? '-');
                    $stColor = match($det['status'] ?? '-') {
                        'Hadir', 'Reward Libur' => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        'Cuti/Izin', 'Izin', 'Sakit', 'Cuti' => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                        'Alpa', 'Alfa', 'Absent' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                        default => 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300',
                    };
                    $dailyBonus = (int) ($det['calculated_bonus'] ?? ($det['bonus_nominal'] ?? 0));
                    $inColorKey = $det['check_in_color'] ?? (!empty($det['is_red_late']) ? 'rose' : (!empty($det['is_late']) ? 'orange' : ((!empty($det['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$det['check_in'])) ? 'emerald' : 'slate')));
                    $outColorKey = $det['check_out_color'] ?? (!empty($det['is_early_checkout']) ? 'rose' : 'slate');
                    $inClass = $inColorMap[$inColorKey] ?? $inColorMap['slate'];
                    $outClass = $outColorMap[$outColorKey] ?? $outColorMap['slate'];
                    $showDailyNominal = $dailyBonus > 0 || (!$isFuture && !in_array($st, ['Off', 'Libur', 'Pending', 'Terjadwal'], true));
                    $payload = [
                        'date_label' => $cDate->translatedFormat('l, d F Y'),
                        'status' => $isFuture && empty($det['check_in']) ? 'Belum Terlaksana' : ($det['status'] ?? '-'),
                        'shift' => $det['shift_name'] ?? 'Reguler',
                        'jadwal' => (!empty($det['shift_start']) && !empty($det['shift_end'])) ? substr($det['shift_start'], 0, 5) . ' – ' . substr($det['shift_end'], 0, 5) : '-',
                        'check_in' => $det['check_in'] ?? '-',
                        'check_out' => $det['check_out'] ?? '-',
                        'check_in_color' => $inColorKey,
                        'check_out_color' => $outColorKey,
                        'is_late' => !empty($det['is_late']),
                        'is_red_late' => !empty($det['is_red_late']),
                        'late_minutes' => (int) ($det['late_minutes'] ?? 0),
                        'is_early_checkout' => !empty($det['is_early_checkout']),
                        'early_checkout_minutes' => (int) ($det['early_checkout_minutes'] ?? 0),
                        'bonus' => $dailyBonus,
                    ];
                @endphp
                <button type="button" @click="selectedDay = @js($payload)"
                        class="w-full text-left bg-white dark:bg-zinc-900 border {{ $isPicket ? 'border-amber-400 dark:border-amber-500/70' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-2xl p-3.5 flex items-center justify-between gap-3 active:scale-[0.98] transition-all shadow-2xs">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl flex flex-col items-center justify-center shrink-0 {{ $cDate->isSunday() ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-white' }}">
                            <span class="text-[9px] font-bold uppercase leading-none">{{ $cDate->translatedFormat('D') }}</span>
                            <span class="text-sm font-extrabold leading-tight mt-0.5">{{ $cDate->format('d') }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $cDate->translatedFormat('d M Y') }}</span>
                                @if($isPicket)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold">Piket</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono mt-0.5">
                                Masuk <span class="{{ $inClass }}">{{ $det['check_in'] ?? '-' }}</span>
                                &bull; Pulang <span class="{{ $outClass }}">{{ $det['check_out'] ?? '-' }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $stColor }}">{{ $st }}</span>
                        @if($showDailyNominal)
                            <div class="text-[11px] font-extrabold font-mono mt-1 {{ $dailyBonus > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-zinc-500' }}">
                                {{ $dailyBonus > 0 ? '+Rp ' . number_format($dailyBonus, 0, ',', '.') : 'Rp 0' }}
                            </div>
                        @endif
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada catatan kehadiran pada periode ini.
                </div>
            @endforelse
        </section>

        <!-- BOTTOM SHEET DETAIL -->
        <div x-show="selectedDay" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="selectedDay = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-[#009846] dark:text-emerald-400" x-text="selectedDay?.status"></span>
                        <h4 class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="selectedDay?.date_label"></h4>
                    </div>
                    <button type="button" @click="selectedDay = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3 flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700 dark:text-zinc-200" x-text="selectedDay?.shift"></span>
                    <span class="font-mono text-slate-500 dark:text-zinc-400" x-text="selectedDay?.jadwal"></span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-center">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jam Masuk</span>
                        <span class="text-base font-extrabold font-mono mt-1 block"
                              :class="{
                                  'text-rose-600 dark:text-rose-400': selectedDay?.check_in_color === 'rose',
                                  'text-orange-600 dark:text-amber-400': selectedDay?.check_in_color === 'orange',
                                  'text-emerald-600 dark:text-emerald-400': selectedDay?.check_in_color === 'emerald',
                                  'text-slate-900 dark:text-white': !selectedDay?.check_in_color || selectedDay?.check_in_color === 'slate'
                              }"
                              x-text="selectedDay?.check_in"></span>
                        <template x-if="selectedDay?.is_late && selectedDay?.late_minutes > 0">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold"
                                  :class="selectedDay?.is_red_late ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                  x-text="'Terlambat ' + selectedDay.late_minutes + ' mnt'"></span>
                        </template>
                        <template x-if="!selectedDay?.is_late && selectedDay?.check_in_color === 'emerald'">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">Tepat Waktu</span>
                        </template>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-center">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jam Pulang</span>
                        <span class="text-base font-extrabold font-mono mt-1 block"
                              :class="selectedDay?.check_out_color === 'rose' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'"
                              x-text="selectedDay?.check_out"></span>
                        <template x-if="selectedDay?.is_early_checkout && selectedDay?.early_checkout_minutes > 0">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
                                  x-text="'Pulang awal ' + selectedDay.early_checkout_minutes + ' mnt'"></span>
                        </template>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#009846]/10 dark:bg-emerald-950/40 border border-[#009846]/25 p-3.5 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#007a38] dark:text-emerald-300">Uang Kehadiran Hari Ini</span>
                    <span class="text-sm font-extrabold font-mono text-[#009846] dark:text-emerald-400" x-text="'Rp ' + Number(selectedDay?.bonus || 0).toLocaleString('id-ID')"></span>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
