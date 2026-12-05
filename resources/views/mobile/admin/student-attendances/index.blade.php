<x-mobile-layout :title="'Absensi Siswa'" :subtitle="($selectedClassroom?->name ?? 'Pilih Rombel') . ' • ' . ($activeTab === 'rekap' ? ($monthNames[(int)$selectedMonth] ?? '') . ' ' . $selectedYear : \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y'))">
    <div class="p-4 space-y-4">

        <!-- TABS -->
        <div class="grid grid-cols-2 gap-2 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-1.5 rounded-2xl">
            <a href="{{ route('student-attendances.index', array_merge(request()->query(), ['tab' => 'harian'])) }}"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center {{ $activeTab !== 'rekap' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300' }}">
                Input Harian
            </a>
            <a href="{{ route('student-attendances.index', array_merge(request()->query(), ['tab' => 'rekap'])) }}"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center {{ $activeTab === 'rekap' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300' }}">
                Rekap Bulanan
            </a>
        </div>

        <!-- FILTERS -->
        <form method="GET" action="{{ route('student-attendances.index') }}" class="space-y-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="grid {{ $activeTab === 'rekap' ? 'grid-cols-3' : 'grid-cols-2' }} gap-2">
                <select name="classroom_id" onchange="this.form.submit()"
                        class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white {{ $activeTab === 'rekap' ? 'col-span-3 sm:col-span-1' : '' }}">
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                @if($activeTab === 'rekap')
                    <select name="month" onchange="this.form.submit()"
                            class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white col-span-2 sm:col-span-1">
                        @foreach($monthNames as $mNum => $mName)
                            <option value="{{ $mNum }}" @selected((int)$selectedMonth === (int)$mNum)>{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select name="year" onchange="this.form.submit()"
                            class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                        @foreach($yearsList as $y)
                            <option value="{{ $y }}" @selected((int)$selectedYear === (int)$y)>{{ $y }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                           class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                @endif
            </div>
        </form>

        @if($activeTab !== 'rekap')
            <!-- STATS SUMMARY -->
            <div class="grid grid-cols-5 gap-1.5 text-center bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3">
                <div><span class="block text-[10px] text-slate-400 font-bold">Total</span><span class="text-sm font-extrabold">{{ $dailyStats['total'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-[#009846] font-bold">Hadir</span><span class="text-sm font-extrabold text-[#009846]">{{ $dailyStats['h'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-amber-600 font-bold">Sakit</span><span class="text-sm font-extrabold text-amber-600">{{ $dailyStats['s'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-sky-600 font-bold">Izin</span><span class="text-sm font-extrabold text-sky-600">{{ $dailyStats['i'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-rose-600 font-bold">Alpa</span><span class="text-sm font-extrabold text-rose-600">{{ $dailyStats['a'] ?? 0 }}</span></div>
            </div>

            <!-- FORM ABSENSI HARIAN -->
            <form method="POST" action="{{ route('student-attendances.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                <input type="hidden" name="date" value="{{ $selectedDate }}">

                @if($students->isNotEmpty())
                    <div class="flex justify-end">
                        <button type="button" onclick="markAllPresent()" class="px-3.5 py-2 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold">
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
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5" x-data="{ st: @js($curStatus) }">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                                    <p class="text-[10px] text-slate-400">NIS {{ $st->nis ?? '-' }}</p>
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
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-lg shadow-[#009846]/25">
                        Simpan Absensi Hari Ini
                    </button>
                @endif
            </form>
        @else
            <!-- REKAP BULANAN -->
            <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5">
                    <span class="text-[10px] font-bold uppercase text-slate-400">Hari Efektif</span>
                    <p class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $monthlyStats['effective_days'] ?? 0 }} Hr</p>
                </div>
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5">
                    <span class="text-[10px] font-bold uppercase text-slate-400">Rata-rata Hadir</span>
                    <p class="text-xl font-extrabold text-[#009846] mt-0.5">{{ $monthlyStats['avg_attendance_rate'] ?? 0 }}%</p>
                </div>
            </div>

            <div class="space-y-2.5">
                @forelse($monthlyRecap as $row)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $row['student']->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1">
                                H: <strong class="text-[#009846]">{{ $row['h'] }}</strong> &bull;
                                S: <strong class="text-amber-600">{{ $row['s'] }}</strong> &bull;
                                I: <strong class="text-sky-600">{{ $row['i'] }}</strong> &bull;
                                A: <strong class="text-rose-600">{{ $row['a'] }}</strong>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold shrink-0">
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

    <script>
        function markAllPresent() {
            document.querySelectorAll('input[type="radio"][data-att-radio="H"]').forEach(el => {
                el.checked = true;
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    </script>
</x-mobile-layout>
