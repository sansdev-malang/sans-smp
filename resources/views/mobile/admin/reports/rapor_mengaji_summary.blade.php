<x-mobile-layout title="Data Rapor Mengaji" :subtitle="'TA ' . ($selectedYear?->name ?? '-') . ' (' . $selectedSemester . ')'" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5">

        {{-- Hero Banner --}}
        <div class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-2xl p-4 text-white shadow-sm space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-100 font-semibold">Rekap Mengaji Siswa</p>
                    <p class="text-2xl font-extrabold font-mono mt-0.5">{{ number_format($totalFiltered) }} Siswa</p>
                </div>
                <a href="{{ $raporUrl }}/mengaji/bilqolam" target="_blank"
                   class="px-3 py-1.5 rounded-xl bg-white/15 text-white text-xs font-bold shrink-0">SANS Rapor</a>
            </div>
            <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-white/15 text-center text-[11px]">
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Siap Cetak</div>
                    <div class="font-bold font-mono">{{ number_format($totalSiapCetak) }}</div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Kurang</div>
                    <div class="font-bold font-mono">{{ number_format($totalBelumLengkap) }}</div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5">
                    <div class="text-emerald-100 text-[10px]">Kosong</div>
                    <div class="font-bold font-mono">{{ number_format($totalBelumDiisi) }}</div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('rekap-rapor-mengaji.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="grid grid-cols-2 gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl">
                @foreach($semesters as $sem)
                    <button type="submit" name="semester" value="{{ $sem['code'] }}"
                        class="py-1.5 rounded-lg text-xs cursor-pointer {{ $selectedSemester === $sem['code'] ? 'bg-white dark:bg-slate-900 text-[#009846] font-bold shadow-xs' : 'text-slate-500' }}">
                        {{ $sem['name'] }}
                    </button>
                @endforeach
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="academic_year_id" onchange="this.form.submit()" class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" @selected($selectedYearId == $ay->id)>TA {{ $ay->name }}</option>
                    @endforeach
                </select>
                <select name="classroom_id" onchange="this.form.submit()" class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    @if($isAdmin || $isKoordinatorGpq)<option value="">Semua Rombel</option>@endif
                    @foreach($classrooms as $c)
                        <option value="{{ $c->id }}" @selected($selectedClassroomId == $c->id)>{{ $c->code ?: $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="group_name" onchange="this.form.submit()" class="h-9 px-2.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    <option value="">Semua Kelompok</option>
                    @foreach($allGroups as $grp)
                        <option value="{{ $grp }}" @selected($selectedGroup == $grp)>{{ $grp }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="h-9 px-2.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    <option value="">Semua Status</option>
                    <option value="siap_cetak" @selected($selectedStatus === 'siap_cetak')>Siap Cetak</option>
                    <option value="belum_lengkap" @selected($selectedStatus === 'belum_lengkap')>Belum Lengkap</option>
                    <option value="belum_diisi" @selected($selectedStatus === 'belum_diisi')>Belum Diisi</option>
                </select>
            </div>
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama siswa atau NIS..."
                    class="flex-1 h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#009846] text-white text-xs font-semibold">Cari</button>
            </div>
        </form>

        @if(!empty($printClassroomUrl))
            <a href="{{ $printClassroomUrl }}" target="_blank"
               class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm">
                <i data-lucide="printer" class="w-4 h-4"></i> Cetak Rapor 1 Rombel (PDF)
            </a>
        @endif

        {{-- List --}}
        <div class="space-y-2.5">
            @forelse($paginatedStudents as $item)
                @php
                    $stBadge = match($item->status_rapor) {
                        'siap_cetak' => 'bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        'belum_lengkap' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                        default => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                    };
                    $stText = match($item->status_rapor) {
                        'siap_cetak' => 'Siap Cetak',
                        'belum_lengkap' => 'Belum Lengkap',
                        default => 'Belum Diisi',
                    };
                @endphp
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $item->full_name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $item->classroom_code ?: $item->classroom_name }} &bull; {{ $item->group_name }} ({{ $item->shift }})</p>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">Jilid: <strong class="text-slate-600 dark:text-slate-300">{{ $item->active_jilid }}</strong> &bull; GPQ: {{ $item->gpq_teacher_name }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $stBadge }}">{{ $stText }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <span class="text-slate-400">NIS: {{ $item->nis ?: '-' }}</span>
                        <a href="{{ $item->print_url }}" target="_blank" class="px-3 py-1 rounded-lg bg-[#009846] text-white font-bold">Cetak PDF</a>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Tidak ada data siswa mengaji sesuai filter.
                </div>
            @endforelse
        </div>

        @if($paginatedStudents->hasPages())
            <div class="pt-1">{{ $paginatedStudents->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
