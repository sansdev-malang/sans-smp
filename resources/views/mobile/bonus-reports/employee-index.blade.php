@php
    \Carbon\Carbon::setLocale('id');
    $cutoffDateVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
    $nowCarbon = \Carbon\Carbon::now();
    $todayDateStr = date('Y-m-d');
    $maxMonth = $nowCarbon->day > $cutoffDateVal
        ? $nowCarbon->copy()->startOfMonth()->addMonth()->format('Y-m')
        : $nowCarbon->format('Y-m');
    $monthStr = $month ?? $maxMonth;
    $selectedMonth = \Carbon\Carbon::parse($monthStr . '-01');
    $cutOffStart = $selectedMonth->copy()->subMonthNoOverflow()->setDay($cutoffDateVal + 1)->format('Y-m-d');
    $cutOffEnd = $selectedMonth->copy()->setDay($cutoffDateVal)->format('Y-m-d');
    $effectiveEnd = min($cutOffEnd, $todayDateStr);

    $prevMonthStr = $selectedMonth->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonthStr = $selectedMonth->copy()->addMonthNoOverflow()->format('Y-m');
    $prevMonthUrl = route('bonus-reports.index', ['month' => $prevMonthStr]);
    $nextMonthUrl = route('bonus-reports.index', ['month' => $nextMonthStr]);

    $report = $reports->first();
    $empName = $report['employee']['name'] ?? auth()->user()->name;
    $dailyDetails = $report['daily_details'] ?? [];
    $cutoffBonus = 0; $countHadir = 0; $countTelat = 0; $countIzin = 0; $countAlfa = 0;
    $periodDays = [];
    foreach ($dailyDetails as $dateStr => $detail) {
        if ($dateStr >= $cutOffStart && $dateStr <= $effectiveEnd) {
            $cutoffBonus += $detail['calculated_bonus'] ?? 0;
            $stLower = strtolower(trim((string) ($detail['status'] ?? '')));
            if (in_array($stLower, ['hadir', 'present', 'reward libur'], true) || !empty($detail['is_reward'])) {
                $countHadir++;
                if (!empty($detail['is_late'])) $countTelat++;
            } elseif (in_array($stLower, ['cuti/izin', 'izin', 'sakit', 'cuti'], true)) {
                $countIzin++;
            } elseif (in_array($stLower, ['alpa', 'alfa', 'alpha', 'absent'], true)) {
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

<x-mobile-layout :title="'Presensi & Uang Hadir'" :subtitle="$empName" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5"
         x-data="{
             currentMonth: @js($monthStr),
             maxMonth: @js($maxMonth),
             cutoffDateVal: @js($cutoffDateVal),
             loadingList: false,
             syncing: false,
             fetchController: null,
             requestToken: 0,
             shiftMonthStr(ym, delta) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const d = new Date(y, (m - 1) + delta, 1);
                 return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
             },
             formatMonthYearIndo(ym) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                 return `${months[(m - 1)] || ''} ${y}`;
             },
             formatCutoffRangeIndo(ym) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                 const startD = new Date(y, m - 2, this.cutoffDateVal + 1);
                 const endD = new Date(y, m - 1, this.cutoffDateVal);
                 return `Cut-off ${String(startD.getDate()).padStart(2, '0')} ${shortMonths[startD.getMonth()]} – ${String(endD.getDate()).padStart(2, '0')} ${shortMonths[endD.getMonth()]} ${endD.getFullYear()}`;
             },
             get prevMonthStr() { return this.shiftMonthStr(this.currentMonth, -1); },
             get nextMonthStr() { return this.shiftMonthStr(this.currentMonth, 1); },
             get isAtMaxMonth() { return this.currentMonth >= this.maxMonth; },
             async loadPeriod(targetMonth, refresh = false) {
                 if (!refresh && (!targetMonth || targetMonth === this.currentMonth || targetMonth > this.maxMonth)) return;
                 if (this.fetchController) {
                     this.fetchController.abort();
                 }
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;

                 this.currentMonth = targetMonth;
                 this.loadingList = true;
                 this.syncing = !!refresh;

                 const periodEl = document.getElementById('bonus-period-label');
                 const cutoffEl = document.getElementById('bonus-cutoff-range');
                 if (periodEl) periodEl.textContent = this.formatMonthYearIndo(targetMonth);
                 if (cutoffEl) cutoffEl.textContent = this.formatCutoffRangeIndo(targetMonth);

                 const targetUrl = new URL(@js(route('bonus-reports.index')), window.location.origin);
                 targetUrl.searchParams.set('month', targetMonth);
                 window.history.replaceState({}, '', targetUrl.toString());

                 const fetchUrl = new URL(targetUrl.toString());
                 if (refresh) fetchUrl.searchParams.set('refresh', '1');
                 try {
                     const res = await fetch(fetchUrl.toString(), {
                         signal: this.fetchController.signal,
                         headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     ['bonus-list-region', 'bonus-hero-amount', 'bonus-hero-stats', 'bonus-period-label', 'bonus-cutoff-range'].forEach((id) => {
                         const nextEl = doc.getElementById(id);
                         const curEl = document.getElementById(id);
                         if (nextEl && curEl) curEl.innerHTML = nextEl.innerHTML;
                     });
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = fetchUrl.toString();
                     return;
                 } finally {
                     if (myToken === this.requestToken) {
                         this.loadingList = false;
                         this.syncing = false;
                     }
                 }
             }
         }">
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
                        <p id="bonus-hero-amount" class="text-2xl font-extrabold font-mono mt-0.5">Rp {{ number_format($cutoffBonus, 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('bonus-reports.index', ['month' => $monthStr, 'refresh' => 1]) }}"
                       data-no-loader
                       @click.prevent="loadPeriod(currentMonth, true)"
                       :class="loadingList ? 'opacity-75 pointer-events-none' : ''"
                       class="h-9 px-3 rounded-xl bg-white/15 border border-white/25 text-xs font-bold flex items-center gap-1.5 shrink-0 text-white">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="{ 'animate-spin': syncing }"></i>
                        <span x-text="syncing ? 'Sinkron...' : 'Sinkron'">Sinkron</span>
                    </a>
                </div>
                <div id="bonus-hero-stats" class="grid grid-cols-4 gap-1.5 pt-2 border-t border-white/15 text-center text-[11px]">
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Hadir</div>
                        <div class="font-bold font-mono">{{ $countHadir }} Hr</div>
                    </div>
                    <div class="bg-white/10 rounded-xl py-1.5">
                        <div class="text-emerald-100 text-[10px]">Terlambat</div>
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

        {{-- Clean Month Switcher --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2 flex items-center justify-between gap-2 shadow-xs">
            <a href="{{ $prevMonthUrl }}" data-no-loader
               :href="'{{ route('bonus-reports.index') }}?month=' + prevMonthStr"
               @click.prevent="loadPeriod(prevMonthStr)"
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <div class="flex-1 min-w-0 text-center px-2 select-none">
                <div id="bonus-period-label" class="text-sm font-extrabold text-slate-900 dark:text-white leading-tight">{{ $selectedMonth->translatedFormat('F Y') }}</div>
                <div id="bonus-cutoff-range" class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                    Cut-off {{ \Carbon\Carbon::parse($cutOffStart)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($cutOffEnd)->translatedFormat('d M Y') }}
                </div>
            </div>
            <a href="{{ $nextMonthUrl }}" data-no-loader
               :href="'{{ route('bonus-reports.index') }}?month=' + nextMonthStr"
               @click.prevent="if (!isAtMaxMonth) loadPeriod(nextMonthStr)"
               x-show="!isAtMaxMonth"
               @if($monthStr >= $maxMonth) style="display: none;" @endif
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
            <span x-show="isAtMaxMonth"
                  @if($monthStr < $maxMonth) style="display: none;" @endif
                  class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/40 flex items-center justify-center text-slate-300 dark:text-slate-600 cursor-not-allowed shrink-0">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </span>
        </div>

        @if($reports->isNotEmpty())
            {{-- Export Quick Links --}}
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('bonus-reports.export', ['month' => $monthStr, 'format' => 'excel']) }}"
                   :href="'{{ route('bonus-reports.export') }}?month=' + currentMonth + '&format=excel'"
                   class="h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-[#009846]"></i>
                    <span>Ekspor Excel</span>
                </a>
                <a href="{{ route('bonus-reports.export', ['month' => $monthStr, 'format' => 'pdf']) }}"
                   :href="'{{ route('bonus-reports.export') }}?month=' + currentMonth + '&format=pdf'"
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
                <div id="bonus-list-skeleton" x-show="loadingList" x-cloak class="divide-y divide-slate-100 dark:divide-slate-800 animate-pulse">
                    @for($sk = 0; $sk < 4; $sk++)
                        <div class="px-3.5 py-3 flex items-center justify-between gap-2">
                            <div class="space-y-1.5 flex-1">
                                <div class="h-3.5 w-32 rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-3 w-44 rounded bg-slate-100 dark:bg-slate-800/70"></div>
                            </div>
                            <div class="h-3.5 w-16 rounded bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                    @endfor
                </div>
                <div id="bonus-list-region" x-show="!loadingList" class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($periodDays as $dStr => $d)
                        @php
                            $bVal = (float) ($d['calculated_bonus'] ?? 0);
                            $cDate = \Carbon\Carbon::parse($dStr);
                            $inColorKey = $d['check_in_color'] ?? (!empty($d['is_red_late']) ? 'rose' : (!empty($d['is_late']) ? 'orange' : ((!empty($d['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$d['check_in'])) ? 'emerald' : 'slate')));
                            $outColorKey = $d['check_out_color'] ?? (!empty($d['is_early_checkout']) ? 'rose' : 'slate');
                            $inClass = $inColorMap[$inColorKey] ?? $inColorMap['slate'];
                            $outClass = $outColorMap[$outColorKey] ?? $outColorMap['slate'];
                            $stLabel = strtolower(trim((string) ($d['status'] ?? '-'))) === 'alpha' ? 'Alpa' : ($d['status'] ?? '-');
                        @endphp
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-slate-100">{{ $cDate->translatedFormat('D, d M Y') }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">
                                    <span class="font-sans">{{ $stLabel }}</span>
                                    &bull; Masuk <span class="{{ $inClass }}">{{ !empty($d['check_in']) ? substr($d['check_in'], 0, 5) : '-' }}</span>
                                    &bull; Pulang <span class="{{ $outClass }}">{{ !empty($d['check_out']) ? substr($d['check_out'], 0, 5) : '-' }}</span>
                                </p>
                            </div>
                            <span class="font-mono font-bold shrink-0 {{ $bVal > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $bVal > 0 ? '+Rp ' . number_format($bVal, 0, ',', '.') : 'Rp 0' }}
                            </span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">Belum ada data kehadiran hingga hari ini pada periode ini.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-mobile-layout>
