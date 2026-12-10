@php
    \Carbon\Carbon::setLocale('id');
    $isRekap = ($activeTab === 'rekap');
    $classroomsMap = $classrooms->pluck('name', 'id')->toArray();
    $selectedClassroomName = $selectedClassroom?->name ?? 'Pilih Rombel';
    $headerSubtitle = $selectedClassroomName . ' • ' . ($isRekap
        ? ($monthNames[(int) $selectedMonth] ?? '') . ' ' . $selectedYear
        : \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y'));
@endphp

<x-mobile-layout :title="'Absensi Siswa'" :subtitle="$headerSubtitle">
    <div class="p-4 pb-6 space-y-4"
         x-data="{
             activeTab: @js($isRekap ? 'rekap' : 'harian'),
             classroomId: @js((string) ($selectedClassroomId ?? '')),
             currentDate: @js($selectedDate),
             currentMonth: {{ (int) $selectedMonth }},
             currentYear: {{ (int) $selectedYear }},
             studentSearch: '',
             classroomsMap: @js($classroomsMap),
             loadingList: false,
             savingAtt: false,
             fetchController: null,
             requestToken: 0,
             get heroClassroomName() {
                 return this.classroomsMap[this.classroomId] || 'Pilih Rombel';
             },
             shiftDateStr(ymd, delta) {
                 const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(ymd || ''));
                 if (!m) return ymd;
                 const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]) + delta);
                 return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
             },
             formatDateDisplay(ymd, withDay = true) {
                 const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(ymd || ''));
                 if (!m) return ymd;
                 const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                 const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                 const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                 const base = `${m[3]} ${months[Number(m[2]) - 1]} ${m[1]}`;
                 return withDay ? `${days[d.getDay()]}, ${base}` : base;
             },
             get prevDateStr() { return this.shiftDateStr(this.currentDate, -1); },
             get nextDateStr() { return this.shiftDateStr(this.currentDate, 1); },
             get dateLabel() { return this.formatDateDisplay(this.currentDate, true); },
             get periodLabel() {
                 const fullMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                 return `${fullMonths[this.currentMonth - 1] || this.currentMonth} ${this.currentYear}`;
             },
             shiftMonth(delta) {
                 const d = new Date(this.currentYear, (this.currentMonth - 1) + delta, 1);
                 this.currentMonth = d.getMonth() + 1;
                 this.currentYear = d.getFullYear();
                 this.loadContent();
             },
             setDate(ymd) {
                 if (!ymd) return;
                 this.currentDate = ymd;
                 this.loadContent();
             },
             setTab(tab) {
                 if (this.activeTab === tab) return;
                 this.activeTab = tab;
                 this.loadContent();
             },
             buildUrl(tab = this.activeTab, date = this.currentDate, m = this.currentMonth, y = this.currentYear) {
                 const url = new URL(@js(route('student-attendances.index')), window.location.origin);
                 url.searchParams.set('tab', tab);
                 if (this.classroomId !== '') url.searchParams.set('classroom_id', this.classroomId);
                 if (tab === 'rekap') {
                     url.searchParams.set('month', m);
                     url.searchParams.set('year', y);
                 } else {
                     url.searchParams.set('date', date);
                 }
                 return url.toString();
             },
             async loadContent() {
                 if (this.fetchController) {
                     this.fetchController.abort();
                 }
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;
                 this.loadingList = true;

                 const subTxt = `${this.heroClassroomName} • ${this.activeTab === 'rekap' ? this.periodLabel : this.formatDateDisplay(this.currentDate, false)}`;
                 const headerSubEl = document.getElementById('mobile-header-subtitle');
                 if (headerSubEl) {
                     headerSubEl.textContent = subTxt;
                     headerSubEl.dataset.origSubtitle = subTxt;
                 }

                 const fetchUrl = this.buildUrl();
                 window.history.replaceState({}, '', fetchUrl);

                 try {
                     const res = await fetch(fetchUrl, {
                         headers: { 'X-Requested-With': 'XMLHttpRequest' },
                         signal: this.fetchController.signal,
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;

                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     const nextContent = doc.getElementById('sa-content-region');
                     const curContent = document.getElementById('sa-content-region');
                     if (!nextContent || !curContent) {
                         window.location.href = fetchUrl;
                         return;
                     }
                     curContent.innerHTML = nextContent.innerHTML;
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = fetchUrl;
                     return;
                 } finally {
                     if (myToken === this.requestToken) {
                         this.loadingList = false;
                     }
                 }
             },
             matchesStudent(name, nis) {
                 const q = this.studentSearch.trim().toLowerCase();
                 if (!q) return true;
                 return String(name || '').toLowerCase().includes(q) || String(nis || '').toLowerCase().includes(q);
             }
         }">

        <!-- HERO HEADER -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100" x-text="activeTab === 'rekap' ? 'Rekap Presensi Siswa' : 'Presensi Harian Siswa'">
                        {{ $isRekap ? 'Rekap Presensi Siswa' : 'Presensi Harian Siswa' }}
                    </span>
                    <p class="text-lg font-extrabold mt-0.5 truncate" x-text="heroClassroomName">{{ $selectedClassroomName }}</p>
                    <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate" x-text="activeTab === 'rekap' ? periodLabel : dateLabel">
                        {{ $isRekap ? (($monthNames[(int) $selectedMonth] ?? '') . ' ' . $selectedYear) : \Carbon\Carbon::parse($selectedDate)->translatedFormat('D, d M Y') }}
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-check" class="w-5 h-5 text-white"></i>
                </div>
            </div>
        </section>

        <!-- TABS -->
        <div class="grid grid-cols-2 gap-2 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-1.5 rounded-2xl shadow-sm">
            <a :href="buildUrl('harian')" data-no-loader @click.prevent="setTab('harian')"
               :class="activeTab !== 'rekap' ? 'bg-[#009846] text-white shadow-sm' : 'text-slate-600 dark:text-zinc-300'"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center transition-colors">
                Input Harian
            </a>
            <a :href="buildUrl('rekap')" data-no-loader @click.prevent="setTab('rekap')"
               :class="activeTab === 'rekap' ? 'bg-[#009846] text-white shadow-sm' : 'text-slate-600 dark:text-zinc-300'"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center transition-colors">
                Rekap Bulanan
            </a>
        </div>

        <!-- FILTERS -->
        <div class="space-y-2.5">
            <!-- PERIOD STEPPER (REKAP) -->
            <div x-show="activeTab === 'rekap'" x-cloak
                 class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm flex items-center justify-between gap-2">
                <button type="button" @click="shiftMonth(-1)"
                        class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                        aria-label="Periode Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </button>
                <div class="flex-1 min-w-0 text-center px-2 select-none">
                    <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate" x-text="periodLabel"></div>
                </div>
                <button type="button" @click="shiftMonth(1)"
                        class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                        aria-label="Periode Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- DATE STEPPER (HARIAN) -->
            <div x-show="activeTab !== 'rekap'"
                 class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm flex items-center justify-between gap-2">
                <a :href="buildUrl('harian', prevDateStr)" data-no-loader @click.prevent="setDate(prevDateStr)"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                   aria-label="Hari Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <label class="relative flex-1 min-w-0 h-10 px-2 flex items-center justify-center gap-1.5 cursor-pointer select-none">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#009846] dark:text-emerald-400 shrink-0"></i>
                    <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate" x-text="dateLabel">{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('D, d M Y') }}</span>
                    <input type="date" name="date" :value="currentDate" @change="setDate($event.target.value)"
                           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                </label>
                <a :href="buildUrl('harian', nextDateStr)" data-no-loader @click.prevent="setDate(nextDateStr)"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                   aria-label="Hari Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <!-- CLASSROOM & STUDENT SEARCH -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <select name="classroom_id" x-model="classroomId" @change="loadContent()"
                        class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white shadow-sm">
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" x-model="studentSearch" placeholder="Cari nama atau NIS siswa..."
                           class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white shadow-sm">
                </div>
            </div>
        </div>

        <!-- PARTIAL SKELETON -->
        <div x-show="loadingList" x-cloak class="space-y-3">
            <div class="h-16 rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 animate-pulse"></div>
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 animate-pulse">
                    <div class="flex items-center justify-between gap-2">
                        <div class="space-y-1.5 flex-1">
                            <div class="h-3.5 w-36 rounded bg-slate-200 dark:bg-zinc-800"></div>
                            <div class="h-3 w-20 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                        </div>
                        <div class="flex gap-1">
                            <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800"></div>
                            <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800"></div>
                            <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800"></div>
                            <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800"></div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- CONTENT REGION -->
        <div id="sa-content-region" x-show="!loadingList" class="space-y-4">
            @if(!$isRekap)
                <!-- STATS SUMMARY -->
                <div class="grid grid-cols-5 gap-1.5 text-center bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3 shadow-sm">
                    <div><span class="block text-[10px] text-slate-400 font-bold">Total</span><span class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $dailyStats['total'] ?? 0 }}</span></div>
                    <div><span class="block text-[10px] text-[#009846] font-bold">Hadir</span><span class="text-sm font-extrabold text-[#009846]">{{ $dailyStats['h'] ?? 0 }}</span></div>
                    <div><span class="block text-[10px] text-amber-600 font-bold">Sakit</span><span class="text-sm font-extrabold text-amber-600">{{ $dailyStats['s'] ?? 0 }}</span></div>
                    <div><span class="block text-[10px] text-sky-600 font-bold">Izin</span><span class="text-sm font-extrabold text-sky-600">{{ $dailyStats['i'] ?? 0 }}</span></div>
                    <div><span class="block text-[10px] text-rose-600 font-bold">Alpa</span><span class="text-sm font-extrabold text-rose-600">{{ $dailyStats['a'] ?? 0 }}</span></div>
                </div>

                <!-- FORM ABSENSI HARIAN -->
                <form method="POST" action="{{ route('student-attendances.store') }}" @submit="savingAtt = true" class="space-y-3">
                    @csrf
                    <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                    <input type="hidden" name="date" value="{{ $selectedDate }}">

                    @if($students->isNotEmpty())
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">{{ $students->count() }} siswa aktif</span>
                            <button type="button" onclick="markAllPresent()"
                                    class="px-3.5 py-2 rounded-full bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-xs font-extrabold active:scale-95 transition">
                                Tandai Semua Hadir (H)
                            </button>
                        </div>
                    @endif

                    <div class="space-y-2.5">
                        @forelse($students as $st)
                            @php
                                $rec = $existingDailyAttendances->get($st->id);
                                $curStatus = $rec->status ?? '';
                                $curNotes = $rec->notes ?? '';
                            @endphp
                            <div x-show="matchesStudent(@js($st->full_name), @js($st->nis ?? ''))"
                                 class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm space-y-2.5"
                                 x-data="{ st: @js($curStatus) }">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if(!empty($st->student_photo_url))
                                            <img src="{{ $st->student_photo_url }}" alt="Foto {{ $st->full_name }}"
                                                 data-photo-popup data-photo-name="{{ $st->full_name }}" data-photo-meta="NIS {{ $st->nis ?? '-' }}"
                                                 class="w-10 h-10 rounded-2xl object-cover shrink-0 cursor-pointer">
                                        @else
                                            <div class="w-10 h-10 rounded-2xl {{ ($st->gender ?? 'L') === 'P' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300' : 'bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                                {{ $st->avatar_initials ?? strtoupper(substr($st->full_name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                                            <p class="text-[10.5px] text-slate-400 dark:text-zinc-500">NIS {{ $st->nis ?? '-' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @foreach(['H' => 'bg-[#009846]', 'S' => 'bg-amber-500', 'I' => 'bg-sky-500', 'A' => 'bg-rose-600'] as $code => $bgActive)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="attendances[{{ $st->id }}][status]" value="{{ $code }}"
                                                       x-model="st" data-att-radio="{{ $code }}" class="sr-only">
                                                <span :class="st === '{{ $code }}' ? '{{ $bgActive }} text-white border-transparent shadow-sm' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-700'"
                                                      class="w-9 h-9 rounded-xl border text-xs font-extrabold flex items-center justify-center transition-all">
                                                    {{ $code }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <input type="text" name="attendances[{{ $st->id }}][notes]" value="{{ $curNotes }}"
                                       placeholder="Catatan opsional (misal: izin acara keluarga)"
                                       class="w-full h-9 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white">
                            </div>
                        @empty
                            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                                Belum ada siswa aktif di rombel ini.
                            </div>
                        @endforelse
                    </div>

                    @if($students->isNotEmpty())
                        <button type="submit" :disabled="savingAtt"
                                class="w-full h-12 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shadow-lg shadow-[#009846]/25 flex items-center justify-center gap-2 disabled:opacity-60 active:scale-[0.99] transition-all">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="savingAtt" x-cloak></i>
                            <span x-text="savingAtt ? 'Menyimpan Absensi...' : 'Simpan Absensi Hari Ini'">Simpan Absensi Hari Ini</span>
                        </button>
                    @endif
                </form>
            @else
                <!-- REKAP BULANAN -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Hari Efektif</span>
                        <p class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $monthlyStats['effective_days'] ?? 0 }} Hr</p>
                    </div>
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Hadir</span>
                        <p class="text-xl font-extrabold text-[#009846] mt-0.5">{{ $monthlyStats['avg_attendance_rate'] ?? 0 }}%</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse($monthlyRecap as $row)
                        <div x-show="matchesStudent(@js($row['student']->full_name), @js($row['student']->nis ?? ''))"
                             class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if(!empty($row['student']->student_photo_url))
                                    <img src="{{ $row['student']->student_photo_url }}" alt="Foto {{ $row['student']->full_name }}"
                                         data-photo-popup data-photo-name="{{ $row['student']->full_name }}" data-photo-meta="NIS {{ $row['student']->nis ?? '-' }}"
                                         class="w-10 h-10 rounded-2xl object-cover shrink-0 cursor-pointer">
                                @else
                                    <div class="w-10 h-10 rounded-2xl {{ ($row['student']->gender ?? 'L') === 'P' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300' : 'bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $row['student']->avatar_initials ?? strtoupper(substr($row['student']->full_name, 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $row['student']->full_name }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10.5px] font-bold">
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-[#009846]">H: {{ $row['h'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/40 text-amber-600">S: {{ $row['s'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-sky-50 dark:bg-sky-950/40 text-sky-600">I: {{ $row['i'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/40 text-rose-600">A: {{ $row['a'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-xs font-extrabold shrink-0">
                                {{ $row['rate'] }}%
                            </span>
                        </div>
                    @empty
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                            Belum ada data rekap bulan ini.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    </div>

    <script>
        function markAllPresent() {
            document.querySelectorAll('input[type="radio"][data-att-radio="H"]').forEach(el => {
                el.checked = true;
                el.dispatchEvent(new Event('change'));
            });
        }
    </script>
</x-mobile-layout>
