@php
    $isSuperAdmin = auth()->user() && auth()->user()->hasRole('super_admin');
    $currentDate = \Carbon\Carbon::parse($month . '-01');
    $prevMonth = $currentDate->copy()->subMonth()->format('Y-m');
    $nextMonth = $currentDate->copy()->addMonth()->format('Y-m');
    $myEmp = $employees->first();
@endphp

<x-mobile-layout :title="'Slip Gaji'" :subtitle="$currentDate->translatedFormat('F Y')">
    <div class="p-4 space-y-4" x-data="{ search: '', statusFilter: 'all' }">

        <!-- MONTH SWITCHER -->
        <form method="GET" action="{{ route('payslips.index') }}"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-2 flex items-center justify-between gap-2 shadow-2xs">
            <a href="{{ route('payslips.index', ['month' => $prevMonth]) }}" class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-700 dark:text-zinc-200">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                   class="h-10 px-3 bg-transparent border-0 text-xs font-extrabold text-slate-900 dark:text-white text-center font-mono">
            <a href="{{ route('payslips.index', ['month' => $nextMonth]) }}" class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-700 dark:text-zinc-200">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </form>

        @if(!empty($globalNote) || !empty($periodNote))
            <section class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50 rounded-3xl p-4 space-y-1.5 text-xs text-amber-900 dark:text-amber-200">
                <p class="font-extrabold flex items-center gap-1.5"><i data-lucide="info" class="w-4 h-4"></i> Catatan HRD</p>
                @if(!empty($periodNote))
                    <p class="whitespace-pre-line leading-relaxed">{{ $periodNote }}</p>
                @endif
                @if(!empty($globalNote))
                    <p class="whitespace-pre-line leading-relaxed opacity-90">{{ $globalNote }}</p>
                @endif
            </section>
        @endif

        @if($isSuperAdmin)
            <div class="space-y-2.5">
                <input type="search" x-model="search" placeholder="Cari nama pegawai atau NIY..."
                       class="w-full h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
                <div class="flex gap-2 overflow-x-auto no-scrollbar">
                    <button type="button" @click="statusFilter = 'all'" :class="statusFilter === 'all' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200 dark:border-zinc-800'" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap">Semua ({{ $employees->count() }})</button>
                    <button type="button" @click="statusFilter = 'ready'" :class="statusFilter === 'ready' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200 dark:border-zinc-800'" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap">Tersedia ({{ $employees->whereNotNull('payslip_url')->count() }})</button>
                    <button type="button" @click="statusFilter = 'pending'" :class="statusFilter === 'pending' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200 dark:border-zinc-800'" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap">Belum Ada ({{ $employees->whereNull('payslip_url')->count() }})</button>
                </div>
            </div>

            <div class="space-y-2.5">
                @forelse($employees as $emp)
                    @php
                        $hasUrl = !empty($emp->payslip_url);
                        $searchStr = strtolower($emp->name . ' ' . ($emp->niy ?? '') . ' ' . ($emp->position ?? ''));
                    @endphp
                    <div x-show="(search.trim() === '' || @js($searchStr).includes(search.toLowerCase())) && (statusFilter === 'all' || statusFilter === '{{ $hasUrl ? 'ready' : 'pending' }}')"
                         class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $emp->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIY {{ $emp->niy ?? '-' }} &bull; {{ $emp->position ?? '-' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $hasUrl ? 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                                {{ $hasUrl ? 'Tersedia' : 'Menunggu' }}
                            </span>
                        </div>
                        @if($hasUrl)
                            <a href="{{ $emp->payslip_url }}" target="_blank"
                               class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                                <i data-lucide="download" class="w-4 h-4"></i> Unduh / Lihat Slip PDF
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                        Tidak ada data pegawai.
                    </div>
                @endforelse
            </div>
        @else
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 shadow-2xs space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="wallet" class="w-6 h-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $myEmp?->name ?? auth()->user()->name }}</h2>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">Slip Gaji Periode {{ $currentDate->translatedFormat('F Y') }}</p>
                    </div>
                </div>

                @if($myEmp && !empty($myEmp->payslip_url))
                    <a href="{{ $myEmp->payslip_url }}" target="_blank"
                       class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold flex items-center justify-center gap-2 shadow-lg shadow-[#009846]/25">
                        <i data-lucide="download" class="w-4 h-4"></i> Buka / Unduh Slip Gaji
                    </a>
                @else
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-center text-xs text-slate-500">
                        Slip gaji bulan {{ $currentDate->translatedFormat('F Y') }} belum tersedia dari HRD Pusat.
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-mobile-layout>
