<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4" x-data="{
        speakerEnabled: localStorage.getItem('pickup_speaker_enabled') !== null 
            ? localStorage.getItem('pickup_speaker_enabled') === '1' 
            : {{ $speakerSetting ? 'true' : 'false' }},
        autoRefresh: true,
        refreshInterval: null,
        isAddModalOpen: false,
        isEditModalOpen: false,
        editForm: {
            id: null,
            student_name: '',
            classroom: '',
            pickup_method: 'self',
            picker_name: '',
            vehicle_plate: '',
            notes: '',
            pickup_time_limit: '',
            status: 'pending',
        },
        isCalling: false,
        toastMessage: '',
        showToast: false,
        activeStudentSearch: '',
        selectedStudentId: '',
        selectedStudentLabel: '',

        init() {
            // Setup interval auto-refresh jika aktif
            this.setupAutoRefresh();

            // Dengarkan perubahan speakerEnabled untuk simpan ke localStorage & database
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
                }, 15000); // 15 detik
            }
        },

        toggleAutoRefresh() {
            this.autoRefresh = !this.autoRefresh;
            this.setupAutoRefresh();
            this.triggerToast(this.autoRefresh ? '🔄 Auto-refresh diaktifkan (tiap 15 dtk).' : '⏸️ Auto-refresh dinonaktifkan.');
        },

        triggerToast(msg) {
            this.toastMessage = msg;
            this.showToast = true;
            setTimeout(() => { this.showToast = false; }, 3500);
        },

        // Web Audio API: 2-Tone Airport / Station Chime Bell
        playChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const now = ctx.currentTime;
                
                // Nada 1: C5 (523.25 Hz)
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

                // Nada 2: E5 (659.25 Hz)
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

        // Web Speech API: Panggilan Suara Speaker Bahasa Indonesia
        speakText(text) {
            if (!this.speakerEnabled) return;

            this.playChime();

            setTimeout(() => {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel(); // Hentikan yang sebelumnya
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'id-ID';
                    utterance.rate = 0.95; // Artikulasi jelas untuk speaker luar ruangan
                    utterance.pitch = 1.05; // Nada ramah & santun

                    // Cari suara berbahasa Indonesia terbaik
                    const voices = window.speechSynthesis.getVoices();
                    const idVoice = voices.find(v => v.lang.startsWith('id') || v.lang === 'id_ID');
                    if (idVoice) {
                        utterance.voice = idVoice;
                    }

                    window.speechSynthesis.speak(utterance);
                }
            }, 550);
        },

        testSpeaker() {
            if (!this.speakerEnabled) {
                this.triggerToast('⚠️ Speaker dalam Mode Hening. Aktifkan toggle speaker untuk menguji audio.');
                return;
            }
            this.speakText('Panggilan percobaan. Sistem speaker pemanggilan penjemputan siswa berfungsi dengan baik.');
            this.triggerToast('🔊 Menguji speaker suara pengumuman...');
        },

        // Aksi Panggil Siswa di Speaker
        callStudent(pickupId) {
            this.isCalling = true;
            fetch(`/digital-pickups/${pickupId}/call`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            })
            .then(res => res.json())
            .then(data => {
                this.isCalling = false;
                if (data.success) {
                    if (this.speakerEnabled) {
                        this.speakText(data.speech_text);
                        this.triggerToast('🔊 Sedang memanggil melalui speaker: ' + data.speech_text);
                    } else {
                        this.triggerToast('✓ Status diubah menjadi Dipanggil (Mode Hening).');
                    }
                    this.reloadTable(false);
                }
            })
            .catch(err => {
                this.isCalling = false;
                console.error(err);
                this.triggerToast('❌ Gagal memanggil penjemputan.');
            });
        },

        // Aksi Konfirmasi Manual 1-Klik Siswa Telah Dijemput
        completePickup(pickupId, studentName) {
            if (!confirm(`Konfirmasi bahwa siswa ${studentName} telah selesai dijemput?`)) return;

            fetch(`/digital-pickups/${pickupId}/complete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.triggerToast(`✓ Siswa ${studentName} selesai dijemput.`);
                    this.reloadTable(false);
                }
            })
            .catch(err => {
                console.error(err);
                this.triggerToast('❌ Gagal mengonfirmasi penjemputan.');
            });
        },

        // Buka Modal Edit
        openEdit(p) {
            this.editForm = {
                id: p.id,
                student_name: p.student_name,
                classroom: p.classroom,
                pickup_method: p.pickup_method,
                picker_name: p.picker_name || '',
                vehicle_plate: p.vehicle_plate || '',
                notes: p.notes || '',
                pickup_time_limit: p.pickup_time_limit || '',
                status: p.status,
            };
            this.isEditModalOpen = true;
        },

        // Simpan Perubahan Data Penjemputan
        submitUpdate() {
            fetch(`/digital-pickups/${this.editForm.id}/update`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify(this.editForm)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.isEditModalOpen = false;
                    this.triggerToast('✓ Data penjemputan berhasil diperbarui.');
                    this.reloadTable(false);
                }
            })
            .catch(err => {
                console.error(err);
                this.triggerToast('❌ Gagal memperbarui data.');
            });
        },

        // Kembalikan Status (Reset Status jika Salah Pencet Panggil atau Selesai)
        resetStatus(pickupId, targetStatus, studentName) {
            const label = targetStatus === 'pending' ? 'Menunggu' : (targetStatus === 'called' ? 'Dipanggil' : targetStatus);
            if (!confirm(`Kembalikan status siswa ${studentName} ke "${label}"? (Mengatasi salah pencet)`)) return;

            fetch(`/digital-pickups/${pickupId}/reset-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ target_status: targetStatus })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.triggerToast(`✓ Status ${studentName} dikembalikan ke ${label}.`);
                    this.reloadTable(false);
                }
            })
            .catch(err => {
                console.error(err);
                this.triggerToast('❌ Gagal mengembalikan status.');
            });
        },

        // Batalkan Permohonan Penjemputan
        cancelPickup(pickupId, studentName) {
            if (!confirm(`Batalkan permohonan penjemputan untuk siswa ${studentName}?`)) return;

            fetch(`/digital-pickups/${pickupId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.triggerToast(`✓ Permohonan penjemputan ${studentName} telah dibatalkan.`);
                    this.reloadTable(false);
                }
            })
            .catch(err => {
                console.error(err);
                this.triggerToast('❌ Gagal membatalkan penjemputan.');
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
                    'Accept': 'text/html'
                }
            })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTable = doc.getElementById('pickup-table-container');
                const currentTable = document.getElementById('pickup-table-container');
                if (newTable && currentTable) {
                    currentTable.innerHTML = newTable.innerHTML;
                    if (window.lucide) lucide.createIcons({ root: currentTable });
                }

                const newStats = doc.getElementById('pickup-stats-container');
                const currentStats = document.getElementById('pickup-stats-container');
                if (newStats && currentStats) {
                    currentStats.innerHTML = newStats.innerHTML;
                    if (window.lucide) lucide.createIcons({ root: currentStats });
                }
            })
            .catch(err => console.error('Gagal reload tabel:', err));
        }
    }">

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
                    Monitoring waktu penjemputan, panggil siswa melalui pengeras suara (speaker), dan konfirmasi kepulangan tanpa scan barcode.
                </p>
            </div>

            <!-- ACTION BUTTONS: SPEAKER TOGGLE & ADD MANUAL -->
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
                        title="Tes Audio Speaker Sekolah"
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

                <!-- INPUT PENJEMPUTAN LANGSUNG (WALK-IN) -->
                <button type="button" @click="isAddModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs hover:shadow-md transition-all active:scale-95">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>+ Catat Jemputan Gerbang</span>
                </button>
            </div>
        </section>

        <!-- STAT METRICS SECTION -->
        <div id="pickup-stats-container" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <!-- 1. Total Hari Ini -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-3.5 bg-white dark:bg-slate-900 shadow-xs">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Total Permohonan</span>
                    <i data-lucide="clipboard-list" class="w-4 h-4 text-blue-500"></i>
                </div>
                <div class="text-xl sm:text-2xl font-black text-slate-900 dark:text-slate-50">
                    {{ $stats['total'] ?? 0 }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Penjemputan hari ini</div>
            </div>

            <!-- 2. Menunggu Penjemput -->
            <div class="rounded-2xl border border-blue-500/25 p-3.5 bg-blue-50/30 dark:bg-blue-950/20 shadow-xs">
                <div class="flex items-center justify-between text-xs text-blue-600 dark:text-blue-400 mb-1">
                    <span>Menunggu di Sekolah</span>
                    <i data-lucide="clock" class="w-4 h-4 text-blue-500"></i>
                </div>
                <div class="text-xl sm:text-2xl font-black text-blue-700 dark:text-blue-300">
                    {{ $stats['pending'] ?? 0 }}
                </div>
                <div class="text-[10px] text-blue-600/70 dark:text-blue-400/70 mt-0.5">Siswa belum dipanggil</div>
            </div>

            <!-- 3. Sedang Dipanggil di Speaker -->
            <div class="rounded-2xl border border-amber-500/30 p-3.5 bg-amber-50/40 dark:bg-amber-950/20 shadow-xs">
                <div class="flex items-center justify-between text-xs text-amber-600 dark:text-amber-400 mb-1">
                    <span>Dipanggil di Speaker</span>
                    <i data-lucide="volume-2" class="w-4 h-4 text-amber-500 animate-pulse"></i>
                </div>
                <div class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                    <span>{{ $stats['called'] ?? 0 }}</span>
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
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                </div>
                <div class="text-xl sm:text-2xl font-black text-emerald-700 dark:text-emerald-300">
                    {{ $stats['completed'] ?? 0 }}
                </div>
                <div class="text-[10px] text-emerald-600/70 dark:text-emerald-400/70 mt-0.5">Sudah pulang aman</div>
            </div>
        </div>

        <!-- FILTER & SEARCH BAR -->
        <form id="filter-pickup-form" method="GET" action="{{ route('digital-pickups.index') }}"
            class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-2.5 bg-white dark:bg-slate-900 p-2.5 sm:p-3 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
            
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Tab Pills -->
                <div class="inline-flex p-0.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs">
                    <button type="submit" name="status" value="active"
                        class="px-3 py-1.5 rounded-lg font-semibold transition-all {{ $statusFilter === 'active' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-50 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                        Aktif Hari Ini
                    </button>
                    <button type="submit" name="status" value="all"
                        class="px-3 py-1.5 rounded-lg font-semibold transition-all {{ $statusFilter === 'all' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-50 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                        Semua
                    </button>
                    <button type="submit" name="status" value="completed"
                        class="px-3 py-1.5 rounded-lg font-semibold transition-all {{ $statusFilter === 'completed' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-50 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                        Selesai
                    </button>
                </div>

                <!-- Date Picker -->
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                    class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-emerald-500">

                <!-- Classroom Filter -->
                <select name="classroom" onchange="this.form.submit()"
                    class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-emerald-500">
                    <option value="">Semua Kelompok / Rombel</option>
                    @foreach($classrooms as $c)
                        <option value="{{ $c->name }}" {{ $selectedClassroom === $c->name ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Search Input -->
            <div class="relative w-full lg:w-72">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama murid, nopol, driver..."
                    class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-emerald-500">
            </div>
        </form>

        <!-- TABLE DATA CONTAINER -->
        <div id="pickup-table-container" class="space-y-3">
            @include('admin.digital-pickups.table')
        </div>

        <!-- MODAL CATAT PENJEMPUTAN LANGSUNG (GERBANG) -->
        <div x-show="isAddModalOpen" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full border border-slate-200 dark:border-slate-800 shadow-2xl p-5 sm:p-6 space-y-4 text-left"
                @click.away="isAddModalOpen = false">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-600 flex items-center justify-center">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Catat Penjemputan di Gerbang</h3>
                    </div>
                    <button @click="isAddModalOpen = false" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>

                <form method="POST" action="{{ route('digital-pickups.store') }}" class="space-y-3.5">
                    @csrf

                    <!-- Pilih Siswa -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pilih Siswa *</label>
                        <select name="student_id" required
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                            <option value="">-- Pilih Nama Siswa --</option>
                            @foreach($activeStudents as $st)
                                <option value="{{ $st->id }}">
                                    {{ $st->full_name }} ({{ $st->classroom?->name ?? 'Tanpa Rombel' }} - NIS {{ $st->nis }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Metode Penjemputan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Metode Penjemputan *</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <label class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-center cursor-pointer hover:border-emerald-500 has-checked:border-emerald-500 has-checked:bg-emerald-50/40 dark:has-checked:bg-emerald-950/40">
                                <input type="radio" name="pickup_method" value="self" checked class="sr-only">
                                <i data-lucide="user-check" class="w-4 h-4 text-emerald-600 mb-1"></i>
                                <span class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">Dijemput Sendiri</span>
                            </label>

                            <label class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-center cursor-pointer hover:border-emerald-500 has-checked:border-emerald-500 has-checked:bg-emerald-50/40 dark:has-checked:bg-emerald-950/40">
                                <input type="radio" name="pickup_method" value="ojol" class="sr-only">
                                <i data-lucide="smartphone" class="w-4 h-4 text-emerald-600 mb-1"></i>
                                <span class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">Ojek Online</span>
                            </label>

                            <label class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-center cursor-pointer hover:border-emerald-500 has-checked:border-emerald-500 has-checked:bg-emerald-50/40 dark:has-checked:bg-emerald-950/40">
                                <input type="radio" name="pickup_method" value="shuttle" class="sr-only">
                                <i data-lucide="bus" class="w-4 h-4 text-emerald-600 mb-1"></i>
                                <span class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">Antar Jemput</span>
                            </label>

                            <label class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-center cursor-pointer hover:border-emerald-500 has-checked:border-emerald-500 has-checked:bg-emerald-50/40 dark:has-checked:bg-emerald-950/40">
                                <input type="radio" name="pickup_method" value="other" class="sr-only">
                                <i data-lucide="users" class="w-4 h-4 text-emerald-600 mb-1"></i>
                                <span class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">Lainnya</span>
                            </label>
                        </div>
                    </div>

                    <!-- Nama Penjemput & Plat Nomor -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Penjemput / Driver</label>
                            <input type="text" name="picker_name" placeholder="cth: Pak Budi / Driver Gojek"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor Plat Kendaraan</label>
                            <input type="text" name="vehicle_plate" placeholder="cth: N 1234 AB"
                                class="w-full px-3 py-2 text-xs uppercase font-mono tracking-wider rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Tambahan (Opsional)</label>
                        <input type="text" name="notes" placeholder="cth: Menunggu di gazebo depan lobi"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <!-- Panggil Langsung Checkbox -->
                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="call_immediately" value="1" checked
                                class="rounded-md border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                Langsung panggil nama siswa sekarang di speaker
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="isAddModalOpen = false"
                            class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs">
                            Simpan & Panggil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL UBAH / EDIT DATA PENJEMPUTAN (MENGATASI SALAH INPUT) -->
        <div x-show="isEditModalOpen" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full border border-slate-200 dark:border-slate-800 shadow-2xl p-5 sm:p-6 space-y-4 text-left"
                @click.away="isEditModalOpen = false">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-600 flex items-center justify-center">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Koreksi / Ubah Data Penjemputan</h3>
                            <p class="text-[11px] text-slate-500" x-text="editForm.student_name + ' (' + editForm.classroom + ')'"></p>
                        </div>
                    </div>
                    <button @click="isEditModalOpen = false" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>

                <form @submit.prevent="submitUpdate" class="space-y-3.5">
                    <!-- Metode Penjemputan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Metode Penjemputan</label>
                        <select x-model="editForm.pickup_method"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                            <option value="self">Dijemput Sendiri</option>
                            <option value="ojol">Ojek Online (Gojek / Grab / Maxim)</option>
                            <option value="shuttle">Antar Jemput Langganan</option>
                            <option value="other">Lainnya (Keluarga/Tetangga)</option>
                        </select>
                    </div>

                    <!-- Nama Penjemput & Plat Nomor -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Penjemput / Driver</label>
                            <input type="text" x-model="editForm.picker_name" placeholder="cth: Pak Budi"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor Plat Kendaraan</label>
                            <input type="text" x-model="editForm.vehicle_plate" placeholder="cth: N 1234 AB"
                                class="w-full px-3 py-2 text-xs uppercase font-mono tracking-wider rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <!-- Batas Waktu & Status -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Batas Jam Tiba (WIB)</label>
                            <input type="time" x-model="editForm.pickup_time_limit"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Penjemputan</label>
                            <select x-model="editForm.status"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                                <option value="pending">Menunggu Penjemput</option>
                                <option value="called">Sedang Dipanggil (Speaker)</option>
                                <option value="completed">Selesai Dijemput</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Khusus</label>
                        <input type="text" x-model="editForm.notes" placeholder="cth: Menunggu di gazebo depan"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="isEditModalOpen = false"
                            class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-admin-layout>
