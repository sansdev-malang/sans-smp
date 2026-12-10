<x-mobile-layout title="Statistik Rombel & Siswa" subtitle="Distribusi & Rasio Kesiswaan" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope>

        {{-- Filters & Export --}}
        <div class="space-y-2.5">
            <form method="GET" action="{{ route('student-reports.index') }}">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="w-full h-11 px-3.5 text-xs font-bold bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                            T.A. {{ $year->name }} {{ $year->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <div data-ajax-sync="actions" class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('student-reports.print', ['academic_year_id' => $selectedYearId]) }}" target="_blank"
                    class="h-10 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-slate-200 text-xs font-extrabold inline-flex items-center justify-center gap-1.5 shadow-2xs active:scale-[0.99] transition">
                    <i data-lucide="printer" class="w-4 h-4 text-[#009846]"></i>
                    <span>Cetak PDF</span>
                </a>
                <a href="{{ route('student-reports.export', ['academic_year_id' => $selectedYearId]) }}"
                    class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>

        <div data-ajax-results class="space-y-3.5">
            {{-- KPI Summary --}}
            <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Siswa Aktif</p>
                    <p class="text-2xl font-extrabold font-mono text-slate-900 dark:text-slate-100 mt-1">{{ number_format($grandTotalStudents) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">L: {{ $grandTotalMale }} ({{ $malePercent }}%) &bull; P: {{ $grandTotalFemale }} ({{ $femalePercent }}%)</p>
                </div>
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Rombel</p>
                    <p class="text-2xl font-extrabold font-mono text-[#009846] dark:text-emerald-400 mt-1">{{ number_format($grandTotalClassrooms) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Inklusi / PDBK: {{ $grandTotalPdbk }} ({{ $pdbkPercent }}%)</p>
                </div>
            </div>

            {{-- Level & Classroom Breakdown --}}
            @forelse($levelReports as $lvlRep)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 bg-slate-50/70 dark:bg-zinc-800/40">
                        <div class="min-w-0">
                            <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $lvlRep['level']->name }}</h3>
                            @if(!empty($lvlRep['coordinator']) && $lvlRep['coordinator'] !== '-')
                                <p class="text-[10.5px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">Koor: {{ $lvlRep['coordinator'] }}</p>
                            @endif
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold font-mono shrink-0">
                            {{ $lvlRep['subtotal_students'] }} Siswa
                        </span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                        @foreach($lvlRep['classrooms'] as $cr)
                            @php
                                $cap = max(1, (int) ($cr['capacity'] ?? 30));
                                $rate = round(($cr['total'] / $cap) * 100);
                            @endphp
                            <div class="p-4 space-y-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $cr['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">Wali: {{ $cr['homeroom_teacher'] ?: '-' }}</p>
                                    </div>
                                    <span class="font-mono text-xs font-extrabold text-[#009846] dark:text-emerald-400 shrink-0">{{ $cr['total'] }}/{{ $cap }}</span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 bg-slate-100 dark:bg-zinc-800 h-2 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full bg-[#009846]" style="width: {{ min(100, $rate) }}%"></div>
                                    </div>
                                    <span class="text-[10.5px] font-mono font-semibold text-slate-500 dark:text-zinc-400 shrink-0">L:{{ $cr['male'] }} P:{{ $cr['female'] }}@if($cr['pdbk'] > 0) &bull; PDBK:{{ $cr['pdbk'] }}@endif</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 rounded-3xl border border-slate-200/80 dark:border-zinc-800 p-8 text-center text-xs text-slate-400 font-semibold">
                    Belum ada data rekapitulasi rombel.
                </div>
            @endforelse
        </div>
    </div>
</x-mobile-layout>
