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

    $globalLines = array_values(array_filter(array_map('trim', explode("\n", (string)$globalNote)), fn($l) => $l !== ''));
    $periodLines = array_values(array_filter(array_map('trim', explode("\n", (string)$periodNote)), fn($l) => $l !== ''));
    $hasNotes = $isSuperAdmin ? (!empty($globalLines) || !empty($periodLines)) : !empty($globalLines);
@endphp
<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 sm:space-y-5 lg:space-y-6 text-left"
         x-data="{
             search: '',
             statusFilter: 'all',
             currentYear: {{ (int) $year }},
             maxYear: {{ (int) $maxYear }},
             loadingYear: false,
             async switchYear(targetYear) {
                 targetYear = parseInt(targetYear, 10);
                 if (this.loadingYear || !targetYear || targetYear === this.currentYear || targetYear > this.maxYear) return;
                 this.loadingYear = true;
                 const url = new URL(@js(route('payslips.index')), window.location.origin);
                 url.searchParams.set('year', String(targetYear));
                 try {
                     const res = await fetch(url.toString(), {
                         headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     const nextList = doc.getElementById('desktop-payslip-list-region');
                     const curList = document.getElementById('desktop-payslip-list-region');
                     if (nextList && curList) {
                         curList.innerHTML = nextList.innerHTML;
                     }
                     const nextCount = doc.getElementById('desktop-payslip-count');
                     const curCount = document.getElementById('desktop-payslip-count');
                     if (nextCount && curCount) {
                         curCount.textContent = nextCount.textContent;
                     }
                     const nextSub = doc.getElementById('desktop-payslip-subtitle');
                     const curSub = document.getElementById('desktop-payslip-subtitle');
                     if (nextSub && curSub) {
                         curSub.textContent = nextSub.textContent;
                     }
                     this.currentYear = targetYear;
                     window.history.replaceState({}, '', url.toString());
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     window.location.href = url.toString();
                     return;
                 } finally {
                     this.loadingYear = false;
                 }
             },
             filterEmployee(el) {
                 const text = (el.getAttribute('data-search') || '').toLowerCase();
                 const status = el.getAttribute('data-status') || '';
                 const matchText = this.search.trim() === '' || text.includes(this.search.toLowerCase());
                 const matchStatus = this.statusFilter === 'all' || status === this.statusFilter;
                 return matchText && matchStatus;
             }
         }">

        <!-- HEADER -->
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2 sm:gap-3 w-full text-left">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Slip Gaji</h2>
                <p id="desktop-payslip-subtitle" class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                    {{ $isSuperAdmin ? 'Kelola dan pantau berkas slip gaji resmi seluruh pegawai.' : ('Daftar slip gaji resmi periode ' . $year . ' (diurutkan dari bulan terbaru).') }}
                </p>
            </div>

            <!-- Period Navigator in Header -->
            @if($isSuperAdmin)
                <form method="GET" action="{{ route('payslips.index') }}" class="w-full md:w-auto">
                    <div class="inline-flex items-center justify-between w-full md:w-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1 rounded-xl shadow-xs">
                        <a href="{{ route('payslips.index', ['month' => $prevMonth]) }}" title="Bulan Sebelumnya ({{ \Carbon\Carbon::parse($prevMonth . '-01')->translatedFormat('M Y') }})" class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </a>
                        <input type="month" id="month" name="month" value="{{ $month }}" class="h-7 px-2 text-xs font-bold bg-transparent text-slate-800 dark:text-slate-200 border-0 focus:ring-0 cursor-pointer text-center font-mono dark:[color-scheme:dark]" onchange="this.form.submit()">
                        <a href="{{ route('payslips.index', ['month' => $nextMonth]) }}" title="Bulan Selanjutnya ({{ \Carbon\Carbon::parse($nextMonth . '-01')->translatedFormat('M Y') }})" class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </form>
            @else
                <div class="w-full md:w-auto inline-flex items-center justify-between md:justify-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1 rounded-xl shadow-xs gap-2">
                    <a href="{{ route('payslips.index', ['year' => $prevYear]) }}"
                       data-no-loader
                       :href="'{{ route('payslips.index') }}?year=' + (currentYear - 1)"
                       :title="'Periode ' + (currentYear - 1)"
                       @click.prevent="switchYear(currentYear - 1)"
                       :class="loadingYear ? 'opacity-50 pointer-events-none' : ''"
                       class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </a>
                    <span class="px-2.5 text-xs font-bold text-slate-800 dark:text-slate-200 select-none" x-text="'Periode ' + currentYear">Periode {{ $year }}</span>
                    <a href="{{ route('payslips.index', ['year' => $nextYear]) }}"
                       data-no-loader
                       :href="'{{ route('payslips.index') }}?year=' + (currentYear + 1)"
                       :title="'Periode ' + (currentYear + 1)"
                       @click.prevent="if (currentYear < maxYear) switchYear(currentYear + 1)"
                       x-show="currentYear < maxYear"
                       @if($nextYear > $maxYear) style="display: none;" @endif
                       :class="loadingYear ? 'opacity-50 pointer-events-none' : ''"
                       class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                    <span x-show="currentYear >= maxYear"
                          @if($nextYear <= $maxYear) style="display: none;" @endif
                          class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-300 dark:text-slate-600 cursor-not-allowed shrink-0">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </span>
                </div>
            @endif
        </header>

        @if($isSuperAdmin)
            <!-- MODERN FILTER & SEARCH SECTION -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3.5 sm:p-4 shadow-sm w-full text-left">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <!-- Search Box -->
                        <div class="relative flex-1 max-w-md">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="m21 21-4.3-4.3"></path>
                                </svg>
                            </span>
                            <input type="text" x-model="search" placeholder="Cari nama pegawai, NIY, atau jabatan..." class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
                            <button type="button" x-show="search.trim() !== ''" @click="search = ''" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer bg-transparent border-0" title="Bersihkan pencarian">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 6 6 18"></path>
                                    <path d="m6 6 12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <!-- Status Filter Pills -->
                        <div class="inline-flex items-center gap-1 bg-slate-50 dark:bg-slate-950/60 p-1 border border-slate-200 dark:border-slate-800 rounded-lg text-xs font-semibold overflow-x-auto">
                            <button type="button" @click="statusFilter = 'all'" :class="statusFilter === 'all' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'" class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-[11px] whitespace-nowrap">
                                Semua ({{ $employees->count() }})
                            </button>
                            <button type="button" @click="statusFilter = 'ready'" :class="statusFilter === 'ready' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'" class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-[11px] whitespace-nowrap">
                                Tersedia ({{ $employees->filter(fn($e) => !empty($e->payslip_url))->count() }})
                            </button>
                            <button type="button" @click="statusFilter = 'pending'" :class="statusFilter === 'pending' ? 'bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200 shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'" class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-[11px] whitespace-nowrap">
                                Belum Ada ({{ $employees->filter(fn($e) => empty($e->payslip_url))->count() }})
                            </button>
                        </div>
                    </div>

                    <div class="text-xs text-slate-500 dark:text-slate-400 shrink-0 self-end sm:self-auto">
                        Periode: <strong class="font-bold text-slate-800 dark:text-slate-200 font-mono">{{ $currentDate->translatedFormat('F Y') }}</strong>
                    </div>
                </div>
            </section>

            <!-- TABLE LIST FOR SUPER ADMIN (Desktop) -->
            <section class="hidden md:block bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden w-full text-left">
                <!-- Table Subheader Legend -->
                <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 bg-slate-500/5 dark:bg-slate-900/50 flex flex-wrap items-center justify-between gap-3 text-[11px] font-semibold text-slate-500">
                    <span class="font-bold text-slate-900 dark:text-slate-200 flex items-center gap-2">
                        <i data-lucide="receipt" class="w-4 h-4 text-indigo-500"></i>
                        Daftar Slip Gaji Pegawai — {{ $currentDate->translatedFormat('F Y') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-400 border border-indigo-200/30 dark:border-indigo-900/30">
                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                        {{ $employees->whereNotNull('payslip_url')->count() }} dari {{ $employees->count() }} slip gaji tersedia
                    </span>
                </div>

                <div class="overflow-x-auto max-h-[calc(100vh-270px)] overflow-y-auto block relative rounded-b-xl border-t border-slate-100 dark:border-slate-800/60 custom-scrollbar">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 z-10 border-b border-slate-200 dark:border-slate-800 shadow-xs">
                            <tr class="text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                                <th class="px-4 py-3 text-center w-12 bg-slate-50 dark:bg-[#0d0d10]">No</th>
                                <th class="px-5 py-3 text-left min-w-[220px] bg-slate-50 dark:bg-[#0d0d10]">Pegawai</th>
                                <th class="px-4 py-3 text-left min-w-[130px] bg-slate-50 dark:bg-[#0d0d10]">Tipe Pegawai</th>
                                <th class="px-4 py-3 text-left min-w-[150px] bg-slate-50 dark:bg-[#0d0d10]">Jabatan</th>
                                <th class="px-4 py-3 text-center w-36 bg-slate-50 dark:bg-[#0d0d10]">Periode</th>
                                <th class="px-4 py-3 text-center w-32 bg-slate-50 dark:bg-[#0d0d10]">Status Slip</th>
                                <th class="px-5 py-3 text-right w-48 bg-slate-50 dark:bg-[#0d0d10]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-slate-700 dark:text-slate-350 font-medium">
                            @forelse($employees as $index => $emp)
                                <tr x-show="filterEmployee($el)"
                                    data-search="{{ strtolower($emp->name . ' ' . ($emp->niy ?? '') . ' ' . ($emp->position ?? '') . ' ' . ($emp->employeeType->name ?? '')) }}"
                                    data-status="{{ $emp->payslip_url ? 'ready' : 'pending' }}"
                                    class="hover:bg-slate-50/60 dark:hover:bg-slate-850/30 transition-colors">
                                    <td class="px-4 py-3.5 text-center text-slate-400 dark:text-slate-500 font-mono text-[11px]">{{ $index + 1 }}</td>
                                    <td class="px-5 py-3.5 text-left">
                                        <div class="flex items-center gap-2.5">
                                            @if(!empty($emp->photo_url))
                                                <img src="{{ $emp->photo_url }}" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($emp->name) }}&background=6366f1&color=fff';">
                                            @else
                                                <div class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-[11px] font-bold text-indigo-600 dark:text-indigo-400 shrink-0">
                                                    {{ strtoupper(substr($emp->name, 0, 2)) }}
                                                </div>
                                            @endif
                                            <div class="flex flex-col min-w-0">
                                                <span class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $emp->name }}</span>
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">NIY: {{ $emp->niy ?? '-' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-left text-xs text-slate-600 dark:text-slate-300">
                                        {{ $emp->employeeType->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-left text-xs">
                                        <span class="font-medium text-slate-700 dark:text-slate-200 block truncate">{{ $emp->position ?? '-' }}</span>
                                        @if(!empty($emp->additional_position))
                                            <span class="text-[10px] text-slate-400 dark:text-slate-500 block truncate">{{ $emp->additional_position }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-xs font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap font-mono">
                                        {{ $currentDate->translatedFormat('F Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        @if($emp->payslip_url)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-100/60 dark:border-emerald-900/40">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Tersedia
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                Belum Ada
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        @if($emp->payslip_url)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a href="{{ $emp->payslip_url }}" target="_blank" title="{{ $emp->original_filename ?? 'Slip Gaji PDF' }}" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-xs">
                                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                                    <span>Slip Gaji</span>
                                                </a>
                                                @if($emp->attachment_url)
                                                    <a href="{{ $emp->attachment_url }}" target="_blank" title="{{ $emp->original_attachment_name ?? 'Lampiran Pendukung' }}" class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg transition-colors border border-slate-200 dark:border-slate-700">
                                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                                        <span>Lampiran</span>
                                                    </a>
                                                @endif
                                            </div>
                                        @else
                                            <span class="inline-flex items-center justify-center h-8 px-3 bg-slate-50 dark:bg-slate-800/60 text-slate-400 dark:text-slate-500 text-xs font-medium rounded-lg border border-slate-200/60 dark:border-slate-800 cursor-not-allowed">
                                                Menunggu HRD
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400">
                                                <i data-lucide="inbox" class="w-5 h-5"></i>
                                            </div>
                                            <span class="text-xs font-medium">Tidak ada data pegawai.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- CARD LIST FOR SUPER ADMIN (Mobile) -->
            <div class="block md:hidden space-y-3">
                @forelse($employees as $emp)
                    <div x-show="filterEmployee($el)"
                         data-search="{{ strtolower($emp->name . ' ' . ($emp->niy ?? '') . ' ' . ($emp->position ?? '') . ' ' . ($emp->employeeType->name ?? '')) }}"
                         data-status="{{ $emp->payslip_url ? 'ready' : 'pending' }}"
                         class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3.5 shadow-xs space-y-3 text-left">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if(!empty($emp->photo_url))
                                    <img src="{{ $emp->photo_url }}" class="w-9 h-9 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($emp->name) }}&background=6366f1&color=fff';">
                                @else
                                    <div class="w-9 h-9 rounded-full bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 shrink-0">
                                        {{ strtoupper(substr($emp->name, 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $emp->name }}</h3>
                                    <p class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">NIY: {{ $emp->niy ?? '-' }}</p>
                                </div>
                            </div>
                            <div class="shrink-0">
                                @if($emp->payslip_url)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-100/60 dark:border-emerald-900/40">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Belum Ada
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 p-2.5 bg-slate-50 dark:bg-slate-950/50 border border-slate-100 dark:border-slate-800/80 rounded-lg text-xs">
                            <div>
                                <span class="text-slate-400 dark:text-slate-500 block text-[9.5px]">Tipe Pegawai</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200 truncate block mt-0.5 text-[11px]">{{ $emp->employeeType->name ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 dark:text-slate-500 block text-[9.5px]">Jabatan</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200 truncate block mt-0.5 text-[11px]">{{ $emp->position ?? '-' }}</span>
                            </div>
                        </div>

                        <div class="pt-0.5 flex gap-2">
                            @if($emp->payslip_url)
                                <a href="{{ $emp->payslip_url }}" target="_blank" title="{{ $emp->original_filename ?? 'Slip Gaji PDF' }}" class="flex-1 inline-flex items-center justify-center gap-1.5 h-8 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-xs">
                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                    <span>Slip Gaji</span>
                                </a>
                                @if($emp->attachment_url)
                                    <a href="{{ $emp->attachment_url }}" target="_blank" title="{{ $emp->original_attachment_name ?? 'Lampiran Pendukung' }}" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg transition-colors border border-slate-200 dark:border-slate-700">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                        <span>Lampiran</span>
                                    </a>
                                @endif
                            @else
                                <span class="w-full inline-flex items-center justify-center h-8 bg-slate-50 dark:bg-slate-800/60 text-slate-400 dark:text-slate-500 text-xs font-medium rounded-lg border border-slate-200/60 dark:border-slate-800 cursor-not-allowed">
                                    Menunggu HRD
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-8 text-center text-slate-500 dark:text-slate-400">
                        <span class="text-xs font-medium">Tidak ada data pegawai.</span>
                    </div>
                @endforelse
            </div>
        @endif

        @if(!$isSuperAdmin)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
                <!-- EMPLOYEE YEARLY PAYSLIP LIST -->
                <div class="{{ $hasNotes ? 'lg:col-span-7 xl:col-span-8' : 'col-span-full' }} space-y-4">
                    @if($myEmployee)
                        <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden text-left">
                            <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500"></div>
                            <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    @if(!empty($myEmployee->photo_url))
                                        <img src="{{ $myEmployee->photo_url }}" class="w-11 h-11 rounded-full object-cover shrink-0 ring-2 ring-slate-100 dark:ring-slate-800 shadow-xs" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($myEmployee->name) }}&background=6366f1&color=fff';">
                                    @else
                                        <div class="w-11 h-11 rounded-full bg-indigo-50 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/60 flex items-center justify-center font-bold text-sm shrink-0">
                                            {{ strtoupper(substr($myEmployee->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-100 truncate">{{ $myEmployee->name }}</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                            NIY: <span class="font-mono">{{ $myEmployee->niy ?? '-' }}</span> &bull; {{ $myEmployee->position ?? '-' }}
                                            @if(!empty($myEmployee->employeeType?->name)) ({{ $myEmployee->employeeType->name }}) @endif
                                        </p>
                                    </div>
                                </div>
                                <span id="desktop-payslip-count" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-900/50">
                                    {{ $payslipRecords->count() }} Slip Tersedia ({{ $year }})
                                </span>
                            </div>
                        </div>
                    @endif

                    @if(!$user?->employee_id)
                        <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60 rounded-xl p-6 text-center text-xs text-amber-800 dark:text-amber-200 font-medium">
                            Akun Anda belum terhubung dengan data pegawai, sehingga daftar slip gaji belum tersedia.
                        </div>
                    @else
                        <div x-show="loadingYear" x-cloak class="space-y-3">
                            @for($sk = 0; $sk < 2; $sk++)
                                <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-xl p-4 sm:p-5 space-y-3 animate-pulse">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="space-y-2">
                                            <div class="h-4 w-36 rounded bg-slate-200 dark:bg-slate-800"></div>
                                            <div class="h-3 w-48 rounded bg-slate-100 dark:bg-slate-800/70"></div>
                                        </div>
                                        <div class="h-9 w-36 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                                    </div>
                                    <div class="h-10 rounded-lg bg-slate-100 dark:bg-slate-800/70"></div>
                                </div>
                            @endfor
                        </div>

                        <div id="desktop-payslip-list-region" x-show="!loadingYear" class="space-y-3">
                            @if($showPendingLatest)
                                <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $latestClosedLabel }}</h4>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400">Periode Terbaru</span>
                                            </div>
                                            <p class="text-[11px] text-slate-400 font-mono mt-0.5">Periode {{ $latestClosedPeriod }}</p>
                                        </div>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Belum Diterbitkan
                                        </span>
                                    </div>
                                    @if(!empty($defaultPeriodNote))
                                        <div class="p-3 rounded-lg bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40 text-xs text-amber-900 dark:text-amber-200 whitespace-pre-line">
                                            {{ $defaultPeriodNote }}
                                        </div>
                                    @endif
                                    <p class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-2">
                                        <i data-lucide="clock" class="w-4 h-4 text-slate-400"></i>
                                        <span>Slip gaji untuk periode {{ $latestClosedLabel }} belum diunggah oleh HRD.</span>
                                    </p>
                                </div>
                            @endif

                            @forelse($payslipRecords as $idx => $slip)
                                @php
                                    $periodStr = $slip['period'] ?? '';
                                    $periodLabel = \Carbon\Carbon::parse($periodStr . '-01')->translatedFormat('F Y');
                                    $isLatestCard = !$showPendingLatest && $idx === 0;
                                    $pNote = trim((string) ($slip['period_note'] ?? ''));
                                @endphp
                                <div class="bg-white dark:bg-slate-900 border {{ $isLatestCard ? 'border-emerald-300 dark:border-emerald-800 ring-1 ring-emerald-500/15' : 'border-slate-200/90 dark:border-slate-800' }} rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $periodLabel }}</h4>
                                                @if($isLatestCard)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/50">Terbaru</span>
                                                @endif
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-500/20">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Tersedia
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-400 font-mono mt-0.5 truncate">
                                                Periode {{ $periodStr }}
                                                @if(!empty($slip['original_filename']))
                                                    &bull; {{ $slip['original_filename'] }}
                                                @endif
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            @if(!empty($slip['file_url']))
                                                <a href="{{ $slip['file_url'] }}" target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center justify-center gap-1.5 h-9 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition shadow-xs">
                                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                                    <span>Unduh Slip Gaji (PDF)</span>
                                                </a>
                                            @endif
                                            @if(!empty($slip['attachment_url']))
                                                <a href="{{ $slip['attachment_url'] }}" target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 bg-slate-100 hover:bg-slate-200/80 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-lg transition border border-slate-200 dark:border-slate-700">
                                                    <i data-lucide="paperclip" class="w-3.5 h-3.5 text-slate-500"></i>
                                                    <span>Lampiran</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>

                                    @if($pNote !== '')
                                        <div class="p-3 rounded-lg bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40 text-xs text-amber-900 dark:text-amber-200 whitespace-pre-line leading-relaxed">
                                            {{ $pNote }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                @if(!$showPendingLatest)
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-8 text-center text-slate-500 dark:text-slate-400">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400">
                                                <i data-lucide="inbox" class="w-5 h-5"></i>
                                            </div>
                                            <span class="text-xs font-medium">Belum ada slip gaji untuk periode {{ $year }}.</span>
                                        </div>
                                    </div>
                                @endif
                            @endforelse
                        </div>
                        </div>
                    @endif
                </div>

                <!-- KETENTUAN UMUM HRD -->
                @if($hasNotes)
                    <div class="lg:col-span-5 xl:col-span-4">
                        <div class="bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/70 dark:border-amber-900/40 rounded-xl p-4 sm:p-5 text-left shadow-3xs space-y-3 sticky top-4">
                            <div class="text-xs space-y-1.5">
                                <div class="font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5 text-[11px]">
                                    <i data-lucide="info" class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400"></i>
                                    <span>Ketentuan Umum HRD:</span>
                                </div>
                                <div class="space-y-1.5 pl-1">
                                    @foreach($globalLines as $idx => $line)
                                        @php
                                            $cleanLine = preg_replace('/^(\d+[\.\)]\s*|[\-\*\•]\s*)/u', '', $line);
                                        @endphp
                                        <div class="flex items-start gap-2 text-slate-600 dark:text-slate-400 leading-relaxed text-xs">
                                            @if(count($globalLines) > 1)
                                                <span class="w-4 h-4 rounded-full bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">
                                                    {{ $idx + 1 }}
                                                </span>
                                            @endif
                                            <span>{{ $cleanLine }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-admin-layout>