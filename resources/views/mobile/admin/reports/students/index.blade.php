<x-mobile-layout title="Statistik Rombel & Siswa" subtitle="Distribusi & Rasio Kesiswaan" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5">

        {{-- Filters & Export --}}
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('student-reports.index') }}" class="flex-1 min-w-0">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="w-full h-10 px-3 text-xs font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                            T.A. {{ $year->name }} {{ $year->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('student-reports.print', ['academic_year_id' => $selectedYearId]) }}" target="_blank"
                class="h-10 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                <i data-lucide="printer" class="w-4 h-4 text-[#009846]"></i>
                <span>Cetak</span>
            </a>
            <a href="{{ route('student-reports.export', ['academic_year_id' => $selectedYearId]) }}"
                class="h-10 px-3 rounded-xl bg-[#009846] text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 shadow-sm">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                <span>Excel</span>
            </a>
        </div>

        {{-- KPI Summary --}}
        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] font-semibold text-slate-500 uppercase">Siswa Aktif</p>
                <p class="text-xl font-extrabold font-mono text-slate-900 dark:text-slate-100 mt-0.5">{{ number_format($grandTotalStudents) }}</p>
                <p class="text-[10px] text-slate-400">L: {{ $grandTotalMale }} ({{ $malePercent }}%) &bull; P: {{ $grandTotalFemale }} ({{ $femalePercent }}%)</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] font-semibold text-slate-500 uppercase">Total Rombel</p>
                <p class="text-xl font-extrabold font-mono text-[#009846] dark:text-emerald-400 mt-0.5">{{ number_format($grandTotalClassrooms) }}</p>
                <p class="text-[10px] text-slate-400">Inklusi / PDBK: {{ $grandTotalPdbk }} ({{ $pdbkPercent }}%)</p>
            </div>
        </div>

        {{-- Level & Classroom Breakdown --}}
        @forelse($levelReports as $lvlRep)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-3.5 py-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/30">
                    <div>
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white">{{ $lvlRep['level']->name }}</h3>
                        @if(!empty($lvlRep['coordinator']) && $lvlRep['coordinator'] !== '-')
                            <p class="text-[10px] text-slate-500">Koor: {{ $lvlRep['coordinator'] }}</p>
                        @endif
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[11px] font-bold font-mono">
                        {{ $lvlRep['subtotal_students'] }} Siswa
                    </span>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($lvlRep['classrooms'] as $cr)
                        @php
                            $cap = max(1, (int) ($cr['capacity'] ?? 30));
                            $rate = round(($cr['total'] / $cap) * 100);
                        @endphp
                        <div class="p-3.5 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $cr['name'] }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">Wali: {{ $cr['homeroom_teacher'] ?: '-' }}</p>
                                </div>
                                <span class="font-mono text-xs font-bold text-[#009846] shrink-0">{{ $cr['total'] }}/{{ $cap }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1 bg-slate-100 dark:bg-slate-800 h-1.5 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-[#009846]" style="width: {{ min(100, $rate) }}%"></div>
                                </div>
                                <span class="text-[10px] font-mono text-slate-500 shrink-0">L:{{ $cr['male'] }} P:{{ $cr['female'] }}@if($cr['pdbk'] > 0) &bull; PDBK:{{ $cr['pdbk'] }}@endif</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                Belum ada data rekapitulasi rombel.
            </div>
        @endforelse
    </div>
</x-mobile-layout>
