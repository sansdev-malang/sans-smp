@php
    $user = auth()->user();
    $isSuperAdmin = $user && $user->hasRole('super_admin');
    $currentDate = \Carbon\Carbon::parse($month . '-01');
    $prevMonth = $currentDate->copy()->subMonth()->format('Y-m');
    $nextMonth = $currentDate->copy()->addMonth()->format('Y-m');
    $prevYear = (int) $year - 1;
    $nextYear = (int) $year + 1;
    $maxYear = max((int) ($defaultYear ?? date('Y')), (int) date('Y'));
    $latestClosedPeriod = $defaultPeriod ?? now()->subMonth()->format('Y-m');
    $latestClosedLabel = \Carbon\Carbon::parse($latestClosedPeriod . '-01')->translatedFormat('F Y');
    $showPendingLatest = !$isSuperAdmin
        && $user?->employee_id
        && (int) $year === (int) substr($latestClosedPeriod, 0, 4)
        && !$payslipRecords->contains(fn ($item) => ($item['period'] ?? '') === $latestClosedPeriod);
@endphp

<x-mobile-layout :title="'Slip Gaji'" :subtitle="$isSuperAdmin ? $currentDate->translatedFormat('F Y') : ('Periode ' . $year)">
    <div class="p-4 space-y-4" x-data="{
        search: '',
        statusFilter: 'all',
        currentYear: {{ (int) $year }},
        maxYear: {{ (int) $maxYear }},
        loadingYear: false,
        async switchYear(targetYear) {
            if (this.loadingYear || targetYear > this.maxYear || targetYear < 2020) return;
            this.loadingYear = true;
            this.currentYear = targetYear;
            const url = new URL(@js(route('payslips.index')), window.location.origin);
            url.searchParams.set('year', targetYear);
            try {
                const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newList = doc.getElementById('payslip-list-region');
                const curList = document.getElementById('payslip-list-region');
                if (!newList || !curList) { window.location.href = url.toString(); return; }
                curList.innerHTML = newList.innerHTML;
                const newCount = doc.getElementById('payslip-hero-count');
                const curCount = document.getElementById('payslip-hero-count');
                if (newCount && curCount) curCount.textContent = newCount.textContent;
                const sub = document.getElementById('mobile-header-subtitle');
                if (sub) { sub.textContent = 'Periode ' + targetYear; sub.dataset.origSubtitle = 'Periode ' + targetYear; }
                window.history.replaceState({}, '', url.pathname + url.search);
                if (typeof lucide !== 'undefined') lucide.createIcons();
            } catch (e) {
                window.location.href = url.toString();
            } finally {
                this.loadingYear = false;
            }
        }
    }">

        @if($isSuperAdmin)
            <!-- SUPER ADMIN HERO -->
            <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Rekap Slip Pegawai</span>
                    <div class="text-lg font-extrabold mt-0.5 truncate">{{ $currentDate->translatedFormat('F Y') }}</div>
                    <div class="text-[11px] text-emerald-100/90 mt-0.5">
                        {{ $employees->whereNotNull('payslip_url')->count() }} dari {{ $employees->count() }} slip tersedia
                    </div>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0">
                    <i data-lucide="wallet" class="w-5 h-5 text-white"></i>
                </div>
            </section>

            <!-- MONTH SWITCHER (ADMIN) -->
            <form method="GET" action="{{ route('payslips.index') }}"
                  class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-2 flex items-center justify-between gap-2 shadow-2xs">
                <a href="{{ route('payslips.index', ['month' => $prevMonth]) }}" class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                       class="h-10 px-3 bg-transparent border-0 text-xs font-extrabold text-slate-900 dark:text-white text-center font-mono">
                <a href="{{ route('payslips.index', ['month' => $nextMonth]) }}" class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition">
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
                        $hasAtt = !empty($emp->attachment_url);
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
                        @if($hasUrl || $hasAtt)
                            <div class="flex items-center gap-2">
                                @if($hasUrl)
                                    <a href="{{ $emp->payslip_url }}" target="_blank" rel="noopener noreferrer"
                                       class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-[0.99] transition">
                                        <i data-lucide="download" class="w-4 h-4"></i> Buka / Unduh PDF
                                    </a>
                                @endif
                                @if($hasAtt)
                                    <a href="{{ $emp->attachment_url }}" target="_blank" rel="noopener noreferrer"
                                       class="h-10 px-3.5 rounded-2xl bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-900/50 text-xs font-extrabold flex items-center justify-center gap-1.5 shrink-0">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Lampiran
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                        Tidak ada data pegawai.
                    </div>
                @endforelse
            </div>
        @else
            <!-- EMPLOYEE YEARLY HERO -->
            <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100" x-text="'SLIP GAJI SAYA • PERIODE ' + currentYear">Slip Gaji Saya &bull; Periode {{ $year }}</span>
                    <h2 class="text-base font-extrabold mt-0.5 truncate">{{ $myEmployee?->raw_name ?? $myEmployee?->name ?? $user->name }}</h2>
                    <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate">
                        {{ $myEmployee?->position ?: ($myEmployee?->employeeType?->name ?? 'Pegawai') }}
                        @if($myEmployee?->niy) &bull; NIY {{ $myEmployee->niy }} @endif
                    </p>
                </div>
                <div class="text-right shrink-0">
                    <span id="payslip-hero-count" class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/15 text-white text-[11px] font-extrabold">
                        {{ $payslipRecords->count() }} Slip
                    </span>
                </div>
            </section>

            <!-- YEAR SWITCHER (NO DROPDOWN / NO MONTH / PARTIAL LIST RELOAD) -->
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-2 flex items-center justify-between gap-2 shadow-2xs">
                <a :href="'{{ route('payslips.index') }}?year=' + (currentYear - 1)" data-no-loader
                   @click.prevent="switchYear(currentYear - 1)"
                   class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition"
                   :title="'Periode ' + (currentYear - 1)">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <span class="flex-1 text-center text-xs font-extrabold text-slate-900 dark:text-white tracking-tight select-none" x-text="'Periode ' + currentYear">
                    Periode {{ $year }}
                </span>
                <a :href="currentYear < maxYear ? ('{{ route('payslips.index') }}?year=' + (currentYear + 1)) : '#'" data-no-loader
                   @click.prevent="if (currentYear < maxYear) switchYear(currentYear + 1)"
                   :class="currentYear < maxYear ? 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 active:scale-95 cursor-pointer' : 'bg-slate-50 dark:bg-zinc-800/50 text-slate-300 dark:text-zinc-600 cursor-not-allowed pointer-events-none'"
                   class="w-10 h-10 rounded-2xl flex items-center justify-center transition"
                   :title="'Periode ' + (currentYear + 1)">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <!-- PARTIAL SKELETON FOR LIST ONLY -->
            <div x-show="loadingYear" x-cloak class="space-y-3">
                @for($skIdx = 0; $skIdx < 3; $skIdx++)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 animate-pulse">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-2 flex-1">
                                <div class="h-4 w-32 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
                                <div class="h-3 w-24 rounded-md bg-slate-100 dark:bg-zinc-800/70"></div>
                            </div>
                            <div class="h-6 w-16 rounded-full bg-slate-100 dark:bg-zinc-800"></div>
                        </div>
                        <div class="h-11 w-full rounded-2xl bg-slate-100 dark:bg-zinc-800/80"></div>
                    </div>
                @endfor
            </div>

            <div id="payslip-list-region" x-show="!loadingYear" class="space-y-4">

            @if(!empty($globalNote))
                <section class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50 rounded-3xl p-4 space-y-1.5 text-xs text-amber-900 dark:text-amber-200">
                    <p class="font-extrabold flex items-center gap-1.5"><i data-lucide="info" class="w-4 h-4 shrink-0"></i> Ketentuan HRD</p>
                    <p class="whitespace-pre-line leading-relaxed">{{ $globalNote }}</p>
                </section>
            @endif

            @if(!$user?->employee_id)
                <div class="p-4 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                    Akun Anda belum terhubung dengan data pegawai, sehingga daftar slip gaji belum tersedia.
                </div>
            @else
                <div class="space-y-3">
                    @if($showPendingLatest)
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $latestClosedLabel }}</h3>
                                        <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold">Terbaru</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">Periode {{ $latestClosedPeriod }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 text-[10px] font-extrabold shrink-0">
                                    Belum Ada
                                </span>
                            </div>
                            @if(!empty($defaultPeriodNote))
                                <div class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-200 whitespace-pre-line">
                                    {{ $defaultPeriodNote }}
                                </div>
                            @endif
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-xs text-slate-500 dark:text-zinc-400 flex items-center gap-2">
                                <i data-lucide="clock" class="w-4 h-4 shrink-0 text-slate-400"></i>
                                <span>Slip gaji {{ $latestClosedLabel }} belum diterbitkan dari HRD.</span>
                            </div>
                        </div>
                    @endif

                    @forelse($payslipRecords as $idx => $slip)
                        @php
                            $periodStr = $slip['period'] ?? '';
                            $periodLabel = \Carbon\Carbon::parse($periodStr . '-01')->translatedFormat('F Y');
                            $isLatestCard = !$showPendingLatest && $idx === 0;
                            $pNote = trim((string) ($slip['period_note'] ?? ''));
                        @endphp
                        <div class="bg-white dark:bg-zinc-900 border {{ $isLatestCard ? 'border-[#009846]/35 ring-1 ring-[#009846]/10' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-3xl p-4 shadow-2xs space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $periodLabel }}</h3>
                                        @if($isLatestCard)
                                            <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold">Terbaru</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        Periode {{ $periodStr }}
                                        @if(!empty($slip['original_filename']))
                                            &bull; {{ \Illuminate\Support\Str::limit($slip['original_filename'], 28) }}
                                        @endif
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400 text-[10px] font-extrabold shrink-0">
                                    Tersedia
                                </span>
                            </div>

                            @if($pNote !== '')
                                <div class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-200 whitespace-pre-line leading-relaxed">
                                    {{ $pNote }}
                                </div>
                            @endif

                            <div class="space-y-2">
                                @if(!empty($slip['file_url']))
                                    <a href="{{ $slip['file_url'] }}" target="_blank" rel="noopener noreferrer"
                                       class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm shadow-[#009846]/20 active:scale-[0.99] transition">
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                        <span>Buka / Unduh Slip PDF</span>
                                    </a>
                                @endif
                                @if(!empty($slip['attachment_url']))
                                    <a href="{{ $slip['attachment_url'] }}" target="_blank" rel="noopener noreferrer"
                                       class="w-full h-10 rounded-2xl bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-900/50 text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-[0.99] transition">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                        <span>{{ \Illuminate\Support\Str::limit($slip['original_attachment_name'] ?: 'Lihat Lampiran Pendukung', 34) }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        @if(!$showPendingLatest)
                            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-10 px-6 text-center space-y-2 shadow-2xs">
                                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                                    <i data-lucide="wallet" class="w-6 h-6"></i>
                                </div>
                                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Belum Ada Slip Gaji</p>
                                <p class="text-xs text-slate-500 dark:text-zinc-400">Slip gaji untuk periode {{ $year }} belum diterbitkan dari HRD.</p>
                            </div>
                        @endif
                    @endforelse
                </div>
            @endif
            </div>
        @endif
    </div>
</x-mobile-layout>
