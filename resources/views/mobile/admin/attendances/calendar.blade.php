@php
    $firstReport = $reports->first();
    $dailyDetails = $firstReport['daily_details'] ?? [];
    $empName = $firstReport['employee']['name'] ?? auth()->user()->name;

    $cutoffDateVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 26);
    $selectedMonth = \Carbon\Carbon::parse(($month ?? date('Y-m')) . '-01');
    $cutOffStart = isset($startDate)
        ? \Carbon\Carbon::parse($startDate)->format('Y-m-d')
        : $selectedMonth->copy()->subMonthNoOverflow()->setDay($cutoffDateVal + 1)->format('Y-m-d');
    $cutOffEnd = isset($endDate)
        ? \Carbon\Carbon::parse($endDate)->format('Y-m-d')
        : $selectedMonth->copy()->setDay($cutoffDateVal)->format('Y-m-d');

    $cutoffDetails = collect($dailyDetails)
        ->filter(fn ($det, $dDate) => $dDate >= $cutOffStart && $dDate <= $cutOffEnd)
        ->sortKeysDesc();

    $hadirCount = $cutoffDetails->filter(fn ($det) => in_array($det['status'] ?? '', ['Hadir', 'Reward Libur'], true) || !empty($det['is_reward']))->count();
    $lateCount = $cutoffDetails->filter(fn ($det) => !empty($det['is_late']))->count();
    $bonusFromDetails = (float) $cutoffDetails->sum(fn ($det) => (float) ($det['calculated_bonus'] ?? 0));
    $bonusTotal = $bonusFromDetails > 0 ? $bonusFromDetails : (float) ($firstReport['total_bonus_nominal'] ?? 0);
@endphp

<x-mobile-layout :title="'Kehadiran Saya'" :subtitle="$empName . ' • ' . \Carbon\Carbon::parse($cutOffStart)->translatedFormat('d M') . '–' . \Carbon\Carbon::parse($cutOffEnd)->translatedFormat('d M')">
    <div class="p-4 space-y-4">

        <!-- SUMMARY HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Uang Hadir Periode Ini</span>
                    <p class="text-2xl font-extrabold font-mono mt-0.5">Rp {{ number_format($bonusTotal, 0, ',', '.') }}</p>
                </div>
                <a href="{{ route('attendances.index', array_merge(request()->query(), ['refresh' => 1])) }}"
                   class="h-9 px-3 rounded-xl bg-white/15 border border-white/25 text-xs font-bold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sinkron
                </a>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Hari Hadir</span><span class="text-sm font-extrabold">{{ $hadirCount }} Hari</span></div>
                <div><span class="block text-[10px] text-emerald-100">Terlambat</span><span class="text-sm font-extrabold">{{ $lateCount }} Kali</span></div>
            </div>
        </section>

        <!-- MONTH FILTER -->
        <form method="GET" action="{{ route('attendances.index') }}">
            <input type="month" name="month" value="{{ request('month', $month) }}" onchange="this.form.submit()"
                   class="w-full h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
        </form>

        <!-- DAILY LOGS (SESUAI PERIODE CUT-OFF SAJA) -->
        <div class="space-y-2.5">
            @forelse($cutoffDetails as $dDate => $det)
                @php
                    $st = $det['status'] ?? '-';
                    $stColor = match($st) {
                        'Hadir', 'Reward Libur' => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        'Cuti/Izin', 'Izin', 'Sakit', 'Cuti' => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                        'Alpa', 'Alfa', 'Absent' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                        default => 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300',
                    };
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($dDate)->translatedFormat('l, d M Y') }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono mt-0.5">
                            Masuk: <strong>{{ $det['check_in'] ?? '-' }}</strong> &bull; Pulang: <strong>{{ $det['check_out'] ?? '-' }}</strong>
                        </p>
                        @if(!empty($det['is_late']))
                            <span class="inline-block mt-1 text-[10px] font-bold text-amber-600">Terlambat {{ abs((int)($det['late_minutes'] ?? 0)) }} menit</span>
                        @endif
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $stColor }}">{{ $st }}</span>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada catatan kehadiran pada periode ini.
                </div>
            @endforelse
        </div>
    </div>
</x-mobile-layout>
