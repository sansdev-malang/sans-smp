<x-mobile-layout title="Uang Kehadiran" subtitle="Rekap Cut-off Payroll Unit SMP" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5" x-data="{ detailReport: null }">

        {{-- Filter & Export --}}
        <form method="GET" action="{{ route('bonus-reports.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIP..."
                    class="flex-1 h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#009846] text-white text-xs font-semibold">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="month" name="month" value="{{ request('month', $month) }}" onchange="this.form.submit()"
                    class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                <select name="position" onchange="this.form.submit()"
                    class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                    <option value="">Semua Jabatan</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos }}" {{ request('position') == $pos ? 'selected' : '' }}>{{ $pos }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        {{-- Summary Banner --}}
        <div class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-2xl p-4 text-white shadow-sm space-y-2">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-100 font-semibold">Total Uang Kehadiran</p>
                    <p class="text-xl font-extrabold font-mono mt-0.5">Rp {{ number_format($totalSemuaBonus, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-emerald-100 mt-0.5">
                        Siklus {{ \Carbon\Carbon::parse($startDateReq)->format('d M') }} - {{ \Carbon\Carbon::parse($endDateReq)->format('d M Y') }}
                    </p>
                </div>
                <div class="flex gap-1.5 shrink-0">
                    <a href="{{ route('bonus-reports.export', array_merge(request()->query(), ['format' => 'excel'])) }}"
                        class="px-2.5 py-1.5 rounded-xl bg-white/15 text-white text-[11px] font-bold">Excel</a>
                    <a href="{{ route('bonus-reports.export', array_merge(request()->query(), ['format' => 'pdf'])) }}"
                        class="px-2.5 py-1.5 rounded-xl bg-white/15 text-white text-[11px] font-bold">PDF</a>
                </div>
            </div>
        </div>

        {{-- Employee List --}}
        <div class="space-y-2">
            @forelse($paginatedReports as $report)
                @php
                    $empName = $report['employee']['name'] ?? 'Tidak Diketahui';
                    $empPos = $report['employee']['position'] ?? ($report['employee']['subject_position'] ?? '-');
                    $bonusNominal = (float) ($report['bonus_nominal'] ?? 0);
                @endphp
                <button type="button" @click="detailReport = @js($report)"
                    class="w-full text-left bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-3 cursor-pointer active:scale-[0.99] transition">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $empName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $empPos }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-extrabold font-mono {{ $bonusNominal > 0 ? 'text-[#009846] dark:text-emerald-400' : 'text-slate-400' }}">
                            Rp {{ number_format($bonusNominal, 0, ',', '.') }}
                        </p>
                        <p class="text-[10px] text-slate-400">Ketuk rincian</p>
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Tidak ada data uang kehadiran.
                </div>
            @endforelse
        </div>

        @if($paginatedReports->hasPages())
            <div class="pt-1">{{ $paginatedReports->links() }}</div>
        @endif

        {{-- Detail Bottom Sheet --}}
        <div x-show="detailReport" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="detailReport = null" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[82vh] flex flex-col overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="detailReport?.employee?.name"></h3>
                        <p class="text-[11px] text-[#009846] font-mono font-bold" x-text="'Total: Rp ' + Number(detailReport?.bonus_nominal || 0).toLocaleString('id-ID')"></p>
                    </div>
                    <button type="button" @click="detailReport = null" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="p-4 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <template x-for="(d, dateKey) in (detailReport?.daily_details || {})" :key="dateKey">
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800 dark:text-slate-100 font-mono" x-text="dateKey"></p>
                                <p class="text-[11px] text-slate-500" x-text="(d.status || '-') + (d.check_in ? ' • Masuk ' + d.check_in : '')"></p>
                            </div>
                            <span class="font-mono font-bold shrink-0"
                                :class="(d.bonus_nominal || 0) > 0 ? 'text-[#009846]' : 'text-slate-400'"
                                x-text="'Rp ' + Number(d.bonus_nominal || 0).toLocaleString('id-ID')"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
