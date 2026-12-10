@php
    $daysMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
@endphp

<x-mobile-layout :title="'Jadwal Piket'" :subtitle="$selectedYear?->name ?? 'Tahun Ajaran Aktif'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ showSwapModal: false }">

        <!-- MY PICKET TODAY -->
        @if($myPicketToday)
            <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-2">
                <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase">Piket Anda Hari Ini</span>
                <h2 class="text-base font-extrabold">{{ $myPicketToday->picketArea?->name }}</h2>
                <p class="text-xs text-emerald-100">Jam Tugas: {{ $myPicketToday->picketArea?->duty_hours ?? '06.30 - 07.00' }} WIB</p>
            </section>
        @endif

        <!-- ACTIONS -->
        <div class="flex items-center gap-2">
            @if(isset($academicYears) && $academicYears->isNotEmpty())
                <form method="GET" action="{{ route('picket-schedules.index') }}" class="flex-1">
                    <select name="academic_year_id" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($academicYears as $yr)
                            <option value="{{ $yr->id }}" @selected($selectedYear && $selectedYear->id == $yr->id)>{{ $yr->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if(auth()->user()->employee_id)
                <button type="button" @click="showSwapModal = true" class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0">
                    Tukar Hari
                </button>
            @endif
            <a data-ajax-sync="pdf-btn" href="{{ route('picket-schedules.download', ['academic_year_id' => $selectedYear?->id]) }}" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center gap-1 shrink-0">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> PDF
            </a>
        </div>

        <div data-ajax-results class="space-y-4">

        <!-- INCOMING SWAPS FOR ME -->
        @if(collect($pendingSwapsForMe)->isNotEmpty())
            <section class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-3xl p-4 space-y-2.5">
                <h3 class="text-xs font-extrabold text-amber-800 dark:text-amber-300 uppercase">Permintaan Tukar Piket Masuk</h3>
                @foreach($pendingSwapsForMe as $sw)
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl p-3 space-y-2 border border-amber-200/70">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $sw->requester?->name }}</p>
                        <p class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($sw->requested_date)->translatedFormat('d M Y') }} ↔ {{ \Carbon\Carbon::parse($sw->target_date)->translatedFormat('d M Y') }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('picket-schedules.swap.approve-target', $sw->id) }}">@csrf<button type="submit" class="w-full h-9 rounded-xl bg-[#009846] text-white text-xs font-bold">Terima</button></form>
                            <form method="POST" action="{{ route('picket-schedules.swap.reject', $sw->id) }}">@csrf<button type="submit" class="w-full h-9 rounded-xl bg-rose-50 text-rose-600 text-xs font-bold">Tolak</button></form>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <!-- SCHEDULE BY AREA -->
        <div class="space-y-3">
            @forelse($areas as $area)
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $area->name }}</h3>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300">{{ $area->duty_hours ?? '06.30 - 07.00' }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                        @foreach($daysMap as $dayNum => $dayName)
                            @php $dayAssigns = $area->schedules->where('day_of_week', $dayNum); @endphp
                            @if($dayAssigns->isNotEmpty())
                                <div class="py-2 flex items-start justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-500 w-16 shrink-0">{{ $dayName }}</span>
                                    <div class="flex-1 text-right space-y-0.5">
                                        @foreach($dayAssigns as $asg)
                                            <span class="block font-bold text-slate-800 dark:text-zinc-200">{{ $asg->employee?->name ?? '-' }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada area piket terjadwal.
                </div>
            @endforelse
        </div>
        </div>

        <!-- SWAP MODAL SHEET -->
        <div x-show="showSwapModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showSwapModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Ajukan Tukar Jadwal Piket</h3>
                <form method="POST" action="{{ route('picket-schedules.swap.request') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Tanggal Piket Saya</label>
                        <input type="date" name="requested_date" required min="{{ date('Y-m-d') }}" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Tukar Dengan Guru</label>
                        <select name="target_employee_id" data-searchable="true" data-search-placeholder="Ketik nama guru pengganti..." required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                            <option value="">-- Pilih Guru Pengganti --</option>
                            @foreach($employees as $emp)
                                @if($emp->id != auth()->user()->employee_id)
                                    <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Tanggal Pengganti</label>
                        <input type="date" name="target_date" required min="{{ date('Y-m-d') }}" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <textarea name="reason" rows="2" placeholder="Alasan tukar jadwal..." class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showSwapModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Kirim Permintaan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
