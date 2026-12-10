<x-mobile-layout :title="'Data Siswa'" :subtitle="($stats['total_active'] ?? $students->total()) . ' siswa aktif'">
    <div class="p-4 pb-6 space-y-4"
         x-data="{
             searchQuery: @js((string) request('search', '')),
             classroomId: @js((string) request('classroom_id', '')),
             statusFilter: @js((string) request('status', 'all')),
             loadingList: false,
             fetchController: null,
             requestToken: 0,
             buildUrl(pageUrl = null) {
                 if (pageUrl) return pageUrl;
                 const url = new URL(@js(route('students.index')), window.location.origin);
                 if (this.searchQuery.trim() !== '') url.searchParams.set('search', this.searchQuery.trim());
                 if (this.classroomId !== '') url.searchParams.set('classroom_id', this.classroomId);
                 if (this.statusFilter !== '') url.searchParams.set('status', this.statusFilter);
                 return url.toString();
             },
             async loadStudents(pageUrl = null) {
                 if (this.fetchController) this.fetchController.abort();
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;
                 this.loadingList = true;

                 const fetchUrl = this.buildUrl(pageUrl);
                 window.history.replaceState({}, '', fetchUrl);

                 try {
                     const res = await fetch(fetchUrl, {
                         headers: { 'X-Requested-With': 'XMLHttpRequest' },
                         signal: this.fetchController.signal,
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     const nextList = doc.getElementById('students-list-region');
                     const curList = document.getElementById('students-list-region');
                     const nextCount = doc.getElementById('students-hero-count');
                     const curCount = document.getElementById('students-hero-count');
                     if (!nextList || !curList) { window.location.href = fetchUrl; return; }
                     curList.innerHTML = nextList.innerHTML;
                     if (nextCount && curCount) curCount.textContent = nextCount.textContent;
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = fetchUrl;
                     return;
                 } finally {
                     if (myToken === this.requestToken) this.loadingList = false;
                 }
             }
         }">

        <!-- HERO STATS + ADD BUTTON -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Buku Induk Siswa SMP</span>
                    <p id="students-hero-count" class="text-2xl font-extrabold mt-0.5">{{ $students->total() }} Siswa</p>
                </div>
                <a href="{{ route('students.create') }}" class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm active:scale-95 transition">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah
                </a>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Aktif</span><span class="text-sm font-extrabold font-mono">{{ $stats['total_active'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Laki-Laki</span><span class="text-sm font-extrabold font-mono">{{ $stats['male'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Perempuan</span><span class="text-sm font-extrabold font-mono">{{ $stats['female'] ?? '-' }}</span></div>
            </div>
        </section>

        <!-- SEARCH & CLASSROOM FILTER -->
        <form method="GET" action="{{ route('students.index') }}" data-no-loader @submit.prevent="loadStudents()" class="space-y-2.5">
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" x-model="searchQuery" placeholder="Cari nama, NIS, atau NISN..."
                           class="w-full h-11 pl-10 pr-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white shadow-sm">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0 shadow-sm">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="classroom_id" x-model="classroomId" @change="loadStudents()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white shadow-sm">
                    <option value="">Semua Rombel</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected(request('classroom_id') == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="status" x-model="statusFilter" @change="loadStudents()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white shadow-sm">
                    <option value="all" @selected(request('status', 'all') === 'all')>Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="lulus" @selected(request('status') === 'lulus')>Lulus</option>
                    <option value="mutasi" @selected(request('status') === 'mutasi')>Mutasi</option>
                </select>
            </div>
        </form>

        <!-- SKELETON -->
        <div x-show="loadingList" x-cloak class="space-y-2.5">
            @for($sk = 0; $sk < 4; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 flex items-center gap-3 animate-pulse">
                    <div class="w-11 h-11 rounded-2xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
                    <div class="space-y-1.5 flex-1">
                        <div class="h-3.5 w-40 rounded bg-slate-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-28 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- STUDENT CARDS -->
        <div id="students-list-region" x-show="!loadingList" class="space-y-2.5">
            @forelse($students as $st)
                @php
                    $stStatus = strtolower((string) ($st->status ?? 'aktif'));
                    $stBadgeCls = match($stStatus) {
                        'aktif' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                        'lulus' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
                        default => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                    };
                @endphp
                <div class="flex items-center justify-between gap-3 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-sm">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        @if($st->student_photo_url)
                            <img src="{{ $st->student_photo_url }}" alt="Foto {{ $st->full_name }}"
                                 data-photo-popup data-photo-name="{{ $st->full_name }}" data-photo-meta="NIS {{ $st->nis ?? '-' }} • {{ $st->classroom?->name ?? 'Belum ada rombel' }}"
                                 class="w-11 h-11 rounded-2xl object-cover shrink-0 cursor-pointer">
                        @else
                            <a href="{{ route('students.show', $st->id) }}"
                               class="w-11 h-11 rounded-2xl {{ $st->gender === 'P' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300' : 'bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' }} font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ $st->avatar_initials ?? strtoupper(substr($st->full_name, 0, 2)) }}
                            </a>
                        @endif
                        <a href="{{ route('students.show', $st->id) }}" class="min-w-0 flex-1 active:opacity-75">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">
                                NIS {{ $st->nis ?? '-' }} &bull; {{ $st->classroom?->name ?? 'Belum ada rombel' }}
                            </p>
                        </a>
                    </div>
                    <a href="{{ route('students.show', $st->id) }}" class="flex items-center gap-1.5 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $stBadgeCls }}">
                            {{ ucfirst($stStatus) }}
                        </span>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                    </a>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold shadow-sm">
                    Tidak ada data siswa ditemukan.
                </div>
            @endforelse

            @if($students->hasPages())
                <div class="flex items-center justify-between pt-2">
                    <a href="{{ $students->previousPageUrl() ?: '#' }}" data-no-loader
                       @click.prevent="if('{{ $students->previousPageUrl() }}') loadStudents('{{ $students->previousPageUrl() }}')"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $students->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500">{{ $students->currentPage() }} / {{ $students->lastPage() }}</span>
                    <a href="{{ $students->nextPageUrl() ?: '#' }}" data-no-loader
                       @click.prevent="if('{{ $students->nextPageUrl() }}') loadStudents('{{ $students->nextPageUrl() }}')"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$students->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        </div>
    </div>
</x-mobile-layout>
