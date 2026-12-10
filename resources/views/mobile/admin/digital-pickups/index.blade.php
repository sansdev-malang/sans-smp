@php
    \Carbon\Carbon::setLocale('id');
    $selectedClassroomName = $selectedClassroom?->name ?? 'Semua Rombel';
    $classroomsMap = $classrooms->pluck('name', 'id')->toArray();
@endphp

<x-mobile-layout :title="'Digital Pickup'" :subtitle="$selectedClassroomName . ' • ' . \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y')">
    <div class="p-4 space-y-4"
         x-data="{
             speakerOn: {{ $speakerSetting ? 'true' : 'false' }},
             currentDate: @js($selectedDate),
             classroomId: @js((string) ($selectedClassroom?->id ?? '')),
             statusFilter: @js($statusFilter),
             searchQuery: @js((string) ($search ?? '')),
             classroomsMap: @js($classroomsMap),
             loadingList: false,
             fetchController: null,
             requestToken: 0,
             get heroClassroomName() {
                 return this.classroomsMap[this.classroomId] || 'Semua Rombel';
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
             buildFilterUrl(targetDate = this.currentDate) {
                 const url = new URL(@js(route('digital-pickups.index')), window.location.origin);
                 url.searchParams.set('date', targetDate);
                 if (this.classroomId !== '') url.searchParams.set('classroom_id', this.classroomId);
                 if (this.statusFilter !== '') url.searchParams.set('status', this.statusFilter);
                 if (this.searchQuery.trim() !== '') url.searchParams.set('search', this.searchQuery.trim());
                 return url.toString();
             },
             async loadPickups(targetDate = this.currentDate) {
                 if (!targetDate) return;
                 if (this.fetchController) {
                     this.fetchController.abort();
                 }
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;

                 this.currentDate = targetDate;
                 window._pickupActiveDate = targetDate;
                 this.loadingList = true;

                 const headerSubEl = document.getElementById('mobile-header-subtitle');
                 if (headerSubEl) {
                     const subTxt = `${this.heroClassroomName} • ${this.formatDateDisplay(targetDate, false)}`;
                     headerSubEl.textContent = subTxt;
                     headerSubEl.dataset.origSubtitle = subTxt;
                 }

                 const fetchUrl = this.buildFilterUrl(targetDate);
                 window.history.replaceState({}, '', fetchUrl);

                 try {
                     const res = await fetch(fetchUrl, {
                         headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                         signal: this.fetchController.signal,
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const data = await res.json();
                     if (myToken !== this.requestToken) return;

                     if (data.table_html !== undefined) {
                         const listEl = document.getElementById('mobile-pickup-list');
                         if (listEl) listEl.innerHTML = data.table_html;
                     }
                     if (data.stats) {
                         document.getElementById('stat-total').textContent = data.stats.total ?? 0;
                         document.getElementById('stat-waiting').textContent = data.stats.waiting ?? 0;
                         document.getElementById('stat-called').textContent = data.stats.called ?? 0;
                         document.getElementById('stat-completed').textContent = data.stats.completed ?? 0;
                     }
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
             selectStatus(st) {
                 this.statusFilter = st;
                 this.loadPickups();
             }
         }"
         x-init="window._pickupActiveDate = currentDate;">

        <!-- STATS + SPEAKER BAR -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Monitor Penjemputan</span>
                    <p class="text-lg font-extrabold leading-tight mt-0.5 truncate" x-text="heroClassroomName">{{ $selectedClassroomName }}</p>
                </div>
                <button type="button"
                        @click="togglePickupSpeaker()"
                        class="h-9 px-3 rounded-xl bg-white/15 border border-white/25 text-xs font-bold flex items-center gap-1.5 shrink-0">
                    <i :data-lucide="speakerOn ? 'volume-2' : 'volume-x'" class="w-4 h-4"></i>
                    <span x-text="speakerOn ? 'Speaker Aktif' : 'Speaker Mati'"></span>
                </button>
            </div>
            <div class="grid grid-cols-4 gap-2 pt-2 border-t border-white/15 text-center">
                <div>
                    <span class="block text-[10px] text-emerald-100">Total</span>
                    <span id="stat-total" class="text-sm font-extrabold font-mono">{{ $stats['total'] }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Menunggu</span>
                    <span id="stat-waiting" class="text-sm font-extrabold font-mono">{{ $stats['waiting'] }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Dipanggil</span>
                    <span id="stat-called" class="text-sm font-extrabold font-mono">{{ $stats['called'] }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Selesai</span>
                    <span id="stat-completed" class="text-sm font-extrabold font-mono">{{ $stats['completed'] }}</span>
                </div>
            </div>
        </section>

        <!-- FILTER BAR -->
        <div class="space-y-2.5">
            <!-- INSTANT DATE STEPPER -->
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm flex items-center justify-between gap-2">
                <a :href="buildFilterUrl(prevDateStr)" data-no-loader
                   @click.prevent="loadPickups(prevDateStr)"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                   aria-label="Hari Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>

                <label class="relative flex-1 min-w-0 h-10 px-2 flex items-center justify-center gap-1.5 cursor-pointer select-none">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#009846] dark:text-emerald-400 shrink-0"></i>
                    <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate" x-text="dateLabel">{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('D, d M Y') }}</span>
                    <input type="date" name="date" :value="currentDate"
                           @change="loadPickups($event.target.value)"
                           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                </label>

                <a :href="buildFilterUrl(nextDateStr)" data-no-loader
                   @click.prevent="loadPickups(nextDateStr)"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
                   aria-label="Hari Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <form id="pickupFilterForm" method="GET" action="{{ route('digital-pickups.index') }}" data-no-loader
                  @submit.prevent="loadPickups()" class="space-y-2.5">
                <select name="classroom_id" x-model="classroomId" @change="loadPickups()"
                        class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroom?->id == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
                    @foreach(['all' => 'Semua', 'waiting' => 'Menunggu', 'called' => 'Dipanggil', 'completed' => 'Selesai'] as $stKey => $stLabel)
                        <a href="{{ route('digital-pickups.index', array_merge(request()->query(), ['status' => $stKey])) }}" data-no-loader
                           @click.prevent="selectStatus('{{ $stKey }}')"
                           :class="statusFilter === '{{ $stKey }}' ? 'bg-[#009846] text-white border-[#009846]' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800'"
                           class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap border transition-colors">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <input type="search" name="search" x-model="searchQuery"
                               placeholder="Cari nama siswa atau NIS..."
                               class="w-full h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white">
                    </div>
                    <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0">Cari</button>
                </div>
            </form>
        </div>

        <!-- PARTIAL SKELETON (ONLY LIST AREA RELOADS) -->
        <div x-show="loadingList" x-cloak class="space-y-3">
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 animate-pulse">
                    <div class="flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 flex-1">
                            <div class="w-10 h-10 rounded-2xl bg-slate-200 dark:bg-zinc-800"></div>
                            <div class="space-y-1.5 flex-1">
                                <div class="h-3.5 w-36 rounded bg-slate-200 dark:bg-zinc-800"></div>
                                <div class="h-3 w-24 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                            </div>
                        </div>
                        <div class="h-5 w-14 rounded-full bg-slate-100 dark:bg-zinc-800"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800"></div>
                        <div class="h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800"></div>
                        <div class="h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800"></div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- LIST CARDS -->
        <div id="mobile-pickup-list" x-show="!loadingList" class="space-y-3">
            @include('mobile.admin.digital-pickups.table')
        </div>
    </div>

    <script>
        const _pickupCsrf = document.querySelector('meta[name="csrf-token"]').content;

        window.pickupQuickAction = async function(action, studentId, pickupId) {
            document.getElementById('global-loading-overlay')?.classList.remove('hidden');
            try {
                const res = await fetch("{{ route('digital-pickups.quick-action') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': _pickupCsrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        action,
                        student_id: studentId,
                        pickup_id: pickupId,
                        date: window._pickupActiveDate || @json($selectedDate),
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    if (data.speech_text && window.speechSynthesis) {
                        try {
                            window.speechSynthesis.cancel();
                            const ut = new SpeechSynthesisUtterance(data.speech_text);
                            ut.lang = 'id-ID';
                            window.speechSynthesis.speak(ut);
                        } catch (_) {}
                    }
                    window.showMobileToast('Berhasil', data.message || 'Status penjemputan diperbarui.', 'success');
                    await refreshMobilePickups();
                } else {
                    window.showMobileToast('Gagal', data.message || 'Tidak dapat memproses.', 'error');
                }
            } catch (e) {
                window.showMobileToast('Gagal', 'Terjadi gangguan jaringan.', 'error');
            } finally {
                document.getElementById('global-loading-overlay')?.classList.add('hidden');
            }
        };

        window.refreshMobilePickups = async function() {
            const url = new URL(window.location.href);
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.table_html !== undefined) {
                document.getElementById('mobile-pickup-list').innerHTML = data.table_html;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            if (data.stats) {
                document.getElementById('stat-total').textContent = data.stats.total ?? 0;
                document.getElementById('stat-waiting').textContent = data.stats.waiting ?? 0;
                document.getElementById('stat-called').textContent = data.stats.called ?? 0;
                document.getElementById('stat-completed').textContent = data.stats.completed ?? 0;
            }
        };

        window.togglePickupSpeaker = async function() {
            const root = document.querySelector('[x-data]');
            const alpineData = Alpine.$data(root);
            const nextState = !alpineData.speakerOn;
            const res = await fetch("{{ route('digital-pickups.toggle-speaker') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': _pickupCsrf, 'Accept': 'application/json' },
                body: JSON.stringify({ enabled: nextState })
            });
            const data = await res.json();
            if (data.success) {
                alpineData.speakerOn = nextState;
                window.showMobileToast('Info', nextState ? 'Speaker panggilan diaktifkan.' : 'Speaker panggilan dimatikan.', 'success');
            }
        };
    </script>
</x-mobile-layout>
