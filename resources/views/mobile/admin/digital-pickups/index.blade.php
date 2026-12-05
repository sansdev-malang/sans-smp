<x-mobile-layout :title="'Digital Pickup'" :subtitle="($selectedClassroom?->name ?? 'Semua Rombel') . ' • ' . \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y')">
    <div class="p-4 space-y-4" x-data="{ speakerOn: {{ $speakerSetting ? 'true' : 'false' }} }">

        <!-- STATS + SPEAKER BAR -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Monitor Penjemputan</span>
                    <p class="text-lg font-extrabold leading-tight mt-0.5">{{ $selectedClassroom?->name ?? 'Semua Rombel' }}</p>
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
        <form id="pickupFilterForm" method="GET" action="{{ route('digital-pickups.index') }}" class="space-y-2.5">
            <div class="grid grid-cols-2 gap-2">
                <select name="classroom_id" onchange="this.form.submit()"
                        class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroom?->id == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                       class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
            </div>

            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
                @foreach(['all' => 'Semua', 'waiting' => 'Menunggu', 'called' => 'Dipanggil', 'completed' => 'Selesai'] as $stKey => $stLabel)
                    <a href="{{ route('digital-pickups.index', array_merge(request()->query(), ['status' => $stKey])) }}"
                       class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap border {{ $statusFilter === $stKey ? 'bg-[#009846] text-white border-[#009846]' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800' }}">
                        {{ $stLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama siswa atau NIS..."
                       class="flex-1 h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white">
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0">Cari</button>
            </div>
        </form>

        <!-- LIST CARDS -->
        <div id="mobile-pickup-list" class="space-y-3">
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
                        date: @json($selectedDate),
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
                window.showMobileToast('Speaker', nextState ? 'Speaker panggilan aktif.' : 'Speaker panggilan dimatikan.', 'success');
            }
        };
    </script>
</x-mobile-layout>
