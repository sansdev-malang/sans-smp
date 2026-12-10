@php
    $daysMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
@endphp

<x-mobile-layout :title="'Kelola Jadwal Piket'" :subtitle="$selectedYear?->name ?? 'Admin Piket'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ showAssign: false, showAreaModal: false }">

        <!-- ACTIONS -->
        <div class="grid grid-cols-2 gap-2">
            <button type="button" @click="showAssign = true" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                <i data-lucide="user-plus" class="w-4 h-4"></i> Tugaskan Guru
            </button>
            <button type="button" @click="showAreaModal = true" class="h-11 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center justify-center gap-1.5">
                <i data-lucide="map-pin" class="w-4 h-4 text-[#009846]"></i> Tambah Area
            </button>
        </div>

        <!-- ACADEMIC YEAR -->
        @if($academicYears->isNotEmpty())
            <form method="GET" action="{{ route('picket-schedules.admin') }}">
                <select name="academic_year_id" onchange="this.form.submit()" class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    @foreach($academicYears as $yr)
                        <option value="{{ $yr->id }}" @selected($selectedYear && $selectedYear->id == $yr->id)>{{ $yr->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif

        <!-- PENDING SWAPS FOR ADMIN -->
        <div data-ajax-results class="space-y-4">
        @if($swaps->where('status', 'approved_target')->isNotEmpty())
            <section class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-3xl p-4 space-y-2.5">
                <h3 class="text-xs font-extrabold text-amber-800 dark:text-amber-300 uppercase">Persetujuan Tukar Piket</h3>
                @foreach($swaps->where('status', 'approved_target') as $sw)
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl p-3 space-y-2 border border-amber-200/70">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $sw->requester?->name }} ↔ {{ $sw->targetEmployee?->name }}</p>
                        <p class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($sw->requested_date)->translatedFormat('d M') }} ↔ {{ \Carbon\Carbon::parse($sw->target_date)->translatedFormat('d M Y') }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('picket-schedules.swap.approve-admin', $sw->id) }}">@csrf<button type="submit" class="w-full h-9 rounded-xl bg-[#009846] text-white text-xs font-bold">Setujui</button></form>
                            <form method="POST" action="{{ route('picket-schedules.swap.reject', $sw->id) }}">@csrf<button type="submit" class="w-full h-9 rounded-xl bg-rose-50 text-rose-600 text-xs font-bold">Tolak</button></form>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <!-- AREA CARDS -->
        <div class="space-y-3">
            @foreach($areas as $area)
                @php $areaScheds = $schedules->where('picket_area_id', $area->id); @endphp
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $area->name }}</h3>
                            <p class="text-[11px] text-slate-400">{{ $area->duty_hours ?? '06.30 - 07.00' }} WIB</p>
                        </div>
                        <form method="POST" action="{{ route('picket-schedules.areas.destroy', $area->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Hapus area piket ini?')" class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                        </form>
                    </div>
                    <div class="space-y-1.5">
                        @forelse($areaScheds as $sc)
                            <div class="flex items-center justify-between px-3 py-2 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-xs">
                                <div>
                                    <span class="font-extrabold text-[#009846] mr-1.5">{{ $daysMap[$sc->day_of_week] ?? 'Hari' }}</span>
                                    <span class="font-bold text-slate-800 dark:text-white">{{ $sc->employee?->name ?? '-' }}</span>
                                </div>
                                <form method="POST" action="{{ route('picket-schedules.assignment.destroy', $sc->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Hapus penugasan piket ini?')" class="text-rose-500 text-xs font-bold">Hapus</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 italic">Belum ada petugas di area ini.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
        </div>

        <!-- ASSIGN MODAL -->
        <div x-show="showAssign" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAssign = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tugaskan Guru Piket</h3>
                <form method="POST" action="{{ route('picket-schedules.assignment.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYear?->id }}">
                    <select name="picket_area_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </select>
                    <select name="day_of_week" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($daysMap as $dN => $dL)<option value="{{ $dN }}">{{ $dL }}</option>@endforeach
                    </select>
                    <select name="employee_id" data-searchable="true" data-search-placeholder="Ketik nama pegawai..." required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showAssign = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ADD AREA MODAL -->
        <div x-show="showAreaModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAreaModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tambah Area Piket</h3>
                <form method="POST" action="{{ route('picket-schedules.areas.store') }}" class="space-y-3">
                    @csrf
                    <input type="text" name="name" required placeholder="Nama Area (misal: Gerbang Utama)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="start_time" value="06:30" placeholder="Jam Mulai" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="text" name="end_time" value="07:00" placeholder="Jam Selesai" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <textarea name="jobs" rows="3" placeholder="Daftar tupoksi (1 baris 1 tugas)" class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showAreaModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Area</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
