<x-mobile-layout title="Data Rapor Mengaji" :subtitle="'TA ' . ($selectedYear?->name ?? '-') . ' (' . $selectedSemester . ')'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope>

        {{-- Hero Banner --}}
        <div data-ajax-sync="hero" class="bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 rounded-3xl p-4 text-white shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-emerald-100 font-bold">Rekap Mengaji Siswa</p>
                    <p class="text-2xl font-extrabold font-mono mt-0.5">{{ number_format($totalFiltered) }} Siswa</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0">
                    <i data-lucide="book-open-check" class="w-5 h-5 text-white"></i>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-white/15 text-center">
                <div class="bg-white/10 rounded-2xl py-2 px-1">
                    <div class="text-emerald-100 text-[10px] font-semibold">Siap Cetak</div>
                    <div class="text-sm font-extrabold font-mono mt-0.5">{{ number_format($totalSiapCetak) }}</div>
                </div>
                <div class="bg-white/10 rounded-2xl py-2 px-1">
                    <div class="text-emerald-100 text-[10px] font-semibold">Kurang</div>
                    <div class="text-sm font-extrabold font-mono mt-0.5">{{ number_format($totalBelumLengkap) }}</div>
                </div>
                <div class="bg-white/10 rounded-2xl py-2 px-1">
                    <div class="text-emerald-100 text-[10px] font-semibold">Kosong</div>
                    <div class="text-sm font-extrabold font-mono mt-0.5">{{ number_format($totalBelumDiisi) }}</div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form id="raporMengajiFilterForm" method="GET" action="{{ route('rekap-rapor-mengaji.index') }}"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 space-y-2.5 shadow-2xs">
            <input type="hidden" name="semester" id="mengaji-sem-input" value="{{ $selectedSemester }}">

            <div data-ajax-sync="semester-tabs" class="grid grid-cols-2 gap-1.5 bg-slate-100 dark:bg-zinc-800 p-1 rounded-2xl">
                @foreach($semesters as $sem)
                    <button type="button"
                            onclick="document.getElementById('mengaji-sem-input').value='{{ $sem['code'] }}'; const f = document.getElementById('raporMengajiFilterForm'); f.requestSubmit ? f.requestSubmit() : f.submit();"
                            class="py-2 rounded-xl text-xs cursor-pointer transition {{ $selectedSemester === $sem['code'] ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 font-extrabold shadow-2xs' : 'text-slate-500 dark:text-zinc-400 font-semibold' }}">
                        {{ $sem['name'] }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-2">
                <select name="academic_year_id" onchange="this.form.submit()" class="h-10 px-3 text-xs font-bold rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" @selected($selectedYearId == $ay->id)>TA {{ $ay->name }}</option>
                    @endforeach
                </select>
                <div data-ajax-sync="filter-classroom">
                    <select name="classroom_id" onchange="this.form.submit()" class="w-full h-10 px-3 text-xs font-bold rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                        @if($isAdmin || $isKoordinatorGpq)<option value="">Semua Rombel</option>@endif
                        @foreach($classrooms as $c)
                            <option value="{{ $c->id }}" @selected($selectedClassroomId == $c->id)>{{ $c->code ?: $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div data-ajax-sync="filter-group">
                    <select name="group_name" onchange="this.form.submit()" class="w-full h-10 px-3 text-xs font-bold rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                        <option value="">Semua Kelompok</option>
                        @foreach($allGroups as $grp)
                            <option value="{{ $grp }}" @selected($selectedGroup == $grp)>{{ $grp }}</option>
                        @endforeach
                    </select>
                </div>
                <select name="status" onchange="this.form.submit()" class="h-10 px-3 text-xs font-bold rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                    <option value="">Semua Status</option>
                    <option value="siap_cetak" @selected($selectedStatus === 'siap_cetak')>Siap Cetak</option>
                    <option value="belum_lengkap" @selected($selectedStatus === 'belum_lengkap')>Belum Lengkap</option>
                    <option value="belum_diisi" @selected($selectedStatus === 'belum_diisi')>Belum Diisi</option>
                </select>
            </div>

            <div class="flex items-center gap-2 pt-0.5">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama siswa atau NIS..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
        </form>

        <div data-ajax-results class="space-y-3">
            @if(!empty($printClassroomUrl))
                <a href="{{ $printClassroomUrl }}" target="_blank"
                   class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm active:scale-[0.99] transition">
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
                            default => 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400',
                        };
                        $stText = match($item->status_rapor) {
                            'siap_cetak' => 'Siap Cetak',
                            'belum_lengkap' => 'Belum Lengkap',
                            default => 'Belum Diisi',
                        };
                    @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $item->full_name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">{{ $item->classroom_code ?: $item->classroom_name }} &bull; {{ $item->group_name }} ({{ $item->shift }})</p>
                                <p class="text-[10.5px] text-slate-400 truncate mt-0.5">Jilid: <strong class="text-slate-600 dark:text-zinc-300">{{ $item->active_jilid }}</strong> &bull; GPQ: {{ $item->gpq_teacher_name }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $stBadge }}">{{ $stText }}</span>
                        </div>
                        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-zinc-800 text-[11px]">
                            <span class="text-slate-400 font-mono">NIS: {{ $item->nis ?: '-' }}</span>
                            <a href="{{ $item->print_url }}" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-[#009846] text-white text-xs font-extrabold active:scale-95 transition">Cetak PDF</a>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 rounded-3xl border border-slate-200/80 dark:border-zinc-800 p-8 text-center text-xs text-slate-400 font-semibold">
                        Tidak ada data siswa mengaji sesuai filter.
                    </div>
                @endforelse
            </div>

            @if($paginatedStudents->hasPages())
                <div class="pt-1">{{ $paginatedStudents->links() }}</div>
            @endif
        </div>
    </div>
</x-mobile-layout>
