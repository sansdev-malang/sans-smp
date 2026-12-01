<x-admin-layout>
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('digitalPickupManager', () => ({
            speakerEnabled: localStorage.getItem('pickup_speaker_enabled') !== null 
                ? localStorage.getItem('pickup_speaker_enabled') === '1' 
                : {{ $speakerSetting ? 'true' : 'false' }},
            autoRefresh: true,
            refreshInterval: null,
            toastMessage: '',
            showToast: false,

            init() {
                this.setupAutoRefresh();
                this.$watch('speakerEnabled', (value) => {
                    localStorage.setItem('pickup_speaker_enabled', value ? '1' : '0');
                    fetch('{{ route('digital-pickups.toggle-speaker') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ enabled: value })
                    }).catch(err => console.error('Gagal sinkron setting speaker:', err));

                    this.triggerToast(value ? '🔊 Speaker Aktif: Panggilan akan berbunyi di speaker.' : '🔇 Mode Hening: Panggilan hanya mengubah status tanpa audio.');
                });
            },

            setupAutoRefresh() {
                if (this.refreshInterval) clearInterval(this.refreshInterval);
                if (this.autoRefresh) {
                    this.refreshInterval = setInterval(() => {
                        this.reloadTable(false);
                    }, 15000);
                }
            },

            toggleAutoRefresh() {
                this.autoRefresh = !this.autoRefresh;
                this.setupAutoRefresh();
                this.triggerToast(this.autoRefresh ? '🔄 Auto-refresh aktif (tiap 15 dtk).' : '⏸️ Auto-refresh dinonaktifkan.');
            },

            triggerToast(msg) {
                this.toastMessage = msg;
                this.showToast = true;
                setTimeout(() => { this.showToast = false; }, 3500);
            },

            playChime() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const now = ctx.currentTime;
                    const osc1 = ctx.createOscillator();
                    const gain1 = ctx.createGain();
                    osc1.type = 'sine';
                    osc1.frequency.setValueAtTime(523.25, now);
                    gain1.gain.setValueAtTime(0.25, now);
                    gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.38);
                    osc1.connect(gain1);
                    gain1.connect(ctx.destination);
                    osc1.start(now);
                    osc1.stop(now + 0.38);

                    const osc2 = ctx.createOscillator();
                    const gain2 = ctx.createGain();
                    osc2.type = 'sine';
                    osc2.frequency.setValueAtTime(659.25, now + 0.22);
                    gain2.gain.setValueAtTime(0.3, now + 0.22);
                    gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.7);
                    osc2.connect(gain2);
                    gain2.connect(ctx.destination);
                    osc2.start(now + 0.22);
                    osc2.stop(now + 0.7);
                } catch (e) {
                    console.warn('Web Audio Chime Error:', e);
                }
            },

            speakText(text) {
                if (!this.speakerEnabled) return;
                this.playChime();
                setTimeout(() => {
                    if ('speechSynthesis' in window) {
                        window.speechSynthesis.cancel();
                        let cleanText = text
                            .replace(/['’`]/g, '')
                            .replace(/\s+/g, ' ')
                            .trim();

                        const utterance = new SpeechSynthesisUtterance(cleanText);
                        utterance.lang = 'id-ID';
                        utterance.rate = 0.9;
                        utterance.pitch = 1.0;
                        const voices = window.speechSynthesis.getVoices();
                        const idVoice = voices.find(v => v.lang.startsWith('id') || v.lang === 'id_ID');
                        if (idVoice) utterance.voice = idVoice;
                        window.speechSynthesis.speak(utterance);
                    }
                }, 550);
            },

            testSpeaker() {
                if (!this.speakerEnabled) {
                    this.triggerToast('⚠️ Speaker dalam Mode Hening. Aktifkan toggle speaker untuk menguji suara.');
                    return;
                }
                this.speakText('Panggilan percobaan. Sistem speaker pemanggilan penjemputan siswa berfungsi dengan baik.');
                this.triggerToast('🔊 Menguji audio speaker pengumuman...');
            },

            triggerAction(action, studentId, pickupId, studentName) {
                const perform = () => {
                    this.executeQuickAction(action, studentId, pickupId, studentName);
                };

                if (action === 'complete') {
                    const msg = 'Konfirmasi bahwa siswa ' + studentName + ' telah selesai dijemput?';
                    if (typeof window.showGlobalConfirmModal === 'function') {
                        window.showGlobalConfirmModal(msg, perform, false);
                        return;
                    }
                    if (!window.confirm(msg)) return;
                } else if (action === 'reset') {
                    const msg = 'Kembalikan status siswa ' + studentName + ' ke Belum Dijemput? (Mengatasi salah pencet)';
                    if (typeof window.showGlobalConfirmModal === 'function') {
                        window.showGlobalConfirmModal(msg, perform, false);
                        return;
                    }
                    if (!window.confirm(msg)) return;
                }

                perform();
            },

            executeQuickAction(action, studentId, pickupId, studentName) {
                const dateInput = document.querySelector('input[name=date]');
                const startDateInput = document.querySelector('input[name=start_date]');
                const selectedDateVal = dateInput ? dateInput.value : (startDateInput ? startDateInput.value : null);

                const payload = {
                    action: action,
                    student_id: studentId,
                    pickup_id: pickupId,
                    date: selectedDateVal,
                };

                fetch('{{ route('digital-pickups.quick-action') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    if (typeof NProgress !== 'undefined') {
                        NProgress.done();
                    }
                    if (data.success) {
                        if (action === 'call' && this.speakerEnabled && data.speech_text) {
                            this.speakText(data.speech_text);
                        }
                        this.triggerToast('✓ ' + data.message);
                        this.reloadTable(false);
                    } else {
                        this.triggerToast('❌ ' + (data.message || 'Gagal memproses aksi.'));
                    }
                })
                .catch(err => {
                    if (typeof NProgress !== 'undefined') {
                        NProgress.done();
                    }
                    console.error(err);
                    this.triggerToast('❌ Terjadi kesalahan koneksi.');
                });
            },

            reloadTable(showIndicator = true) {
                const form = document.getElementById('filter-pickup-form');
                if (!form) return;
                const formData = new FormData(form);
                const params = new URLSearchParams(formData);

                fetch(`${window.location.pathname}?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => {
                    const contentType = res.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        return res.json().then(data => {
                            if (data.table_html) {
                                const currentTable = document.getElementById('pickup-table-container');
                                if (currentTable) {
                                    currentTable.innerHTML = data.table_html;
                                    if (window.lucide) lucide.createIcons({ root: currentTable });
                                }
                            }
                            if (data.stats) {
                                this.updateStats(data.stats);
                            }
                        });
                    } else {
                        return res.text().then(html => {
                            const currentTable = document.getElementById('pickup-table-container');
                            if (currentTable) {
                                currentTable.innerHTML = html;
                                if (window.lucide) lucide.createIcons({ root: currentTable });
                            }
                        });
                    }
                })
                .catch(err => console.error('Gagal reload tabel:', err));
            },

            updateStats(stats) {
                const elTotal = document.getElementById('stat-total');
                const elWaiting = document.getElementById('stat-waiting');
                const elCalled = document.getElementById('stat-called');
                const elCompleted = document.getElementById('stat-completed');

                if (elTotal && stats.total !== undefined) elTotal.textContent = stats.total;
                if (elWaiting && stats.waiting !== undefined) elWaiting.textContent = stats.waiting;
                if (elCalled && stats.called !== undefined) elCalled.textContent = stats.called;
                if (elCompleted && stats.completed !== undefined) elCompleted.textContent = stats.completed;
            }
        }));
    });
    </script>

    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4" x-data="digitalPickupManager">

        <!-- TOAST NOTIFICATION FLOATING -->
        <div x-show="showToast" x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="fixed bottom-6 right-6 z-[9999] max-w-md bg-slate-900/95 dark:bg-white/95 text-white dark:text-slate-900 px-4 py-3 rounded-2xl shadow-2xl border border-slate-700 dark:border-slate-200 text-xs font-semibold flex items-center gap-3 backdrop-blur-md">
            <span class="flex h-2.5 w-2.5 relative">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
            </span>
            <span x-text="toastMessage" class="flex-1 leading-snug"></span>
            <button @click="showToast = false" class="text-slate-400 hover:text-white dark:hover:text-slate-900 ml-1">&times;</button>
        </div>

        <!-- HEADER SECTION -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 w-full text-left">
            <div class="flex flex-col gap-0.5">
                <div class="flex items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50 flex items-center gap-2">
                        <i data-lucide="car" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                        <span>Digital Pickup (Penjemputan Siswa)</span>
                    </h2>
                    @if(($stats['called'] ?? 0) > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/25 animate-pulse">
                            {{ $stats['called'] }} Sedang Dipanggil
                        </span>
                    @endif
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                    Daftar siswa otomatis muncul per rombel. Panggil nama siswa ke speaker sekolah atau konfirmasi selesai cukup 1-klik di kolom aksi.
                </p>
            </div>

            <!-- ACTION BUTTONS: SPEAKER TOGGLE & LIVE REFRESH -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- SPEAKER ON/OFF CONTROL BOX -->
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
                    <span class="text-xs font-medium text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                        <span x-show="speakerEnabled" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                            <i data-lucide="volume-2" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">Speaker Aktif</span>
                        </span>
                        <span x-show="!speakerEnabled" class="text-slate-400 flex items-center gap-1" x-cloak>
                            <i data-lucide="volume-x" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">Mode Hening</span>
                        </span>
                    </span>

                    <!-- SWITCH TOGGLE -->
                    <button type="button" @click="speakerEnabled = !speakerEnabled"
                        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-hidden"
                        :class="speakerEnabled ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-700'">
                        <span class="sr-only">Toggle Speaker Panggilan</span>
                        <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                            :class="speakerEnabled ? 'translate-x-4' : 'translate-x-0'"></span>
                    </button>

                    <!-- TEST SPEAKER BUTTON -->
                    <button type="button" @click="testSpeaker()"
                        title="Tes Suara Speaker Sekolah"
                        class="p-1 rounded-lg text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors ml-1">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <!-- AUTO REFRESH TOGGLE BUTTON -->
                <button type="button" @click="toggleAutoRefresh()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-medium transition-colors shadow-xs"
                    :class="autoRefresh 
                        ? 'border-indigo-500/30 bg-indigo-50/60 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400' 
                        : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400'">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="autoRefresh ? 'animate-spin' : ''" style="animation-duration: 6s;"></i>
                    <span class="hidden sm:inline" x-text="autoRefresh ? 'Auto Live' : 'Live Paused'"></span>
                </button>
            </div>
        </section>

        <!-- STAT METRICS SECTION -->
        <div id="pickup-stats-container" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <!-- 1. Total Siswa Rombel -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-3.5 bg-white dark:bg-slate-900 shadow-xs">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Siswa di Rombel</span>
                    <i data-lucide="users" class="w-4 h-4 text-blue-500"></i>
                </div>
                <div id="stat-total" class="text-xl sm:text-2xl font-black text-slate-900 dark:text-slate-50">
                    {{ $stats['total'] ?? 0 }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">{{ $selectedClassroom?->full_name ?? ($selectedClassroom?->classLevel ? ($selectedClassroom->classLevel->name . ' - ' . $selectedClassroom->name) : $selectedClassroom?->name ?? 'Semua Rombel') }}</div>
            </div>

            <!-- 2. Belum Dijemput / Menunggu -->
            <div class="rounded-2xl border border-blue-500/25 p-3.5 bg-blue-50/30 dark:bg-blue-950/20 shadow-xs">
                <div class="flex items-center justify-between text-xs text-blue-600 dark:text-blue-400 mb-1">
                    <span>Belum Dijemput</span>
                    <i data-lucide="clock" class="w-4 h-4 text-blue-500"></i>
                </div>
                <div id="stat-waiting" class="text-xl sm:text-2xl font-black text-blue-700 dark:text-blue-300">
                    {{ $stats['waiting'] ?? 0 }}
                </div>
                <div class="text-[10px] text-blue-600/70 dark:text-blue-400/70 mt-0.5">Menunggu penjemput tiba</div>
            </div>

            <!-- 3. Sedang Dipanggil di Speaker -->
            <div class="rounded-2xl border border-amber-500/30 p-3.5 bg-amber-50/40 dark:bg-amber-950/20 shadow-xs">
                <div class="flex items-center justify-between text-xs text-amber-600 dark:text-amber-400 mb-1">
                    <span>Dipanggil di Speaker</span>
                    <i data-lucide="volume-2" class="w-4 h-4 text-amber-500 animate-pulse"></i>
                </div>
                <div class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                    <span id="stat-called">{{ $stats['called'] ?? 0 }}</span>
                    @if(($stats['called'] ?? 0) > 0)
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
                    @endif
                </div>
                <div class="text-[10px] text-amber-600/70 dark:text-amber-400/70 mt-0.5">Penjemput sudah di gerbang</div>
            </div>

            <!-- 4. Selesai Dijemput -->
            <div class="rounded-2xl border border-emerald-500/25 p-3.5 bg-emerald-50/30 dark:bg-emerald-950/20 shadow-xs">
                <div class="flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 mb-1">
                    <span>Selesai Dijemput</span>
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                </div>
                <div id="stat-completed" class="text-xl sm:text-2xl font-black text-emerald-700 dark:text-emerald-300">
                    {{ $stats['completed'] ?? 0 }}
                </div>
                <div class="text-[10px] text-emerald-600/70 dark:text-emerald-400/70 mt-0.5">Sudah pulang aman</div>
            </div>
        </div>

        <!-- FILTER & SELECTION BAR -->
        <section class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-3 sm:p-4 shadow-xs">
            <form id="filter-pickup-form" method="GET" action="{{ route('digital-pickups.index') }}" 
                  class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <!-- PILIH ROMBEL / KELAS -->
                    <div class="w-full sm:w-60">
                        <label for="classroom_id" class="sr-only">Pilih Rombel / Kelas</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <i data-lucide="school" class="w-4 h-4"></i>
                            </span>
                            <select id="classroom_id" name="classroom_id" onchange="document.getElementById('filter-pickup-form').submit()"
                                class="w-full pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-800 dark:text-slate-100 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                                @foreach($classrooms as $c)
                                    <option value="{{ $c->id }}" {{ ($selectedClassroom?->id == $c->id) ? 'selected' : '' }}>
                                        {{ $c->full_name ?? ($c->classLevel ? ($c->classLevel->name . ' - ' . $c->name) : $c->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- DROPDOWN PERIODE / PRESET -->
                    <div class="w-full sm:w-36">
                        <select name="period" onchange="document.getElementById('filter-pickup-form').submit()"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-800 dark:text-slate-100 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                            <option value="today" {{ $period === 'today' ? 'selected' : '' }}>📅 Hari Ini</option>
                            <option value="yesterday" {{ $period === 'yesterday' ? 'selected' : '' }}>Kemarin</option>
                            <option value="this_week" {{ $period === 'this_week' ? 'selected' : '' }}>Pekan Ini</option>
                            <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                            <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Rentang Kustom</option>
                        </select>
                    </div>

                    <!-- TANGGAL / RENTANG PERIODE -->
                    @if($period === 'custom')
                        <div class="flex items-center gap-1.5 w-full sm:w-auto">
                            <input type="date" name="start_date" value="{{ $startDate }}"
                                class="px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-800 dark:text-slate-100">
                            <span class="text-xs text-slate-400">s/d</span>
                            <input type="date" name="end_date" value="{{ $endDate }}" onchange="document.getElementById('filter-pickup-form').submit()"
                                class="px-2.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-800 dark:text-slate-100">
                        </div>
                    @else
                        <div class="w-full sm:w-40">
                            <input type="date" name="date" value="{{ $startDate }}" onchange="document.getElementById('filter-pickup-form').submit()"
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-800 dark:text-slate-100 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                        </div>
                    @endif

                    <!-- FILTER STATUS TABS -->
                    <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/60 rounded-xl border border-slate-200/60 dark:border-slate-700/60 text-xs">
                        <button type="button" @click="document.querySelector('input[name=status]').value = 'all'; document.getElementById('filter-pickup-form').submit();"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all {{ $statusFilter === 'all' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                            Semua
                        </button>
                        <button type="button" @click="document.querySelector('input[name=status]').value = 'waiting'; document.getElementById('filter-pickup-form').submit();"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all {{ $statusFilter === 'waiting' ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                            Belum Dijemput
                        </button>
                        <button type="button" @click="document.querySelector('input[name=status]').value = 'called'; document.getElementById('filter-pickup-form').submit();"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all {{ $statusFilter === 'called' ? 'bg-white dark:bg-slate-900 text-amber-600 dark:text-amber-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                            Dipanggil
                        </button>
                        <button type="button" @click="document.querySelector('input[name=status]').value = 'completed'; document.getElementById('filter-pickup-form').submit();"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all {{ $statusFilter === 'completed' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                            Selesai
                        </button>
                    </div>
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                </div>

                <!-- CARI NAMA SISWA / NIS -->
                <div class="relative w-full lg:w-72">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama murid atau NIS..."
                        class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:outline-hidden focus:ring-2 focus:ring-emerald-500">
                </div>
            </form>
        </section>

        <!-- TABLE CONTAINER (REAL-TIME VIA AJAX & BLADE) -->
        <div id="pickup-table-container">
            @include('admin.digital-pickups.table')
        </div>

    </div>
</x-admin-layout>
