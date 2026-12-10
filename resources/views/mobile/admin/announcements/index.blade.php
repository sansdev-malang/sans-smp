@php
    $canManage = auth()->user() && auth()->user()->isAdmin();
    $isSuperAdmin = auth()->user() && auth()->user()->hasRole('super_admin');
    $activeCategory = request('category', 'all');
    $searchQuery = trim((string) request('search', ''));
    $categories = [
        'all' => 'Semua',
        'umum' => 'Umum',
        'kepegawaian' => 'Kepegawaian',
        'akademik' => 'Akademik',
        'penting' => 'Penting',
    ];
@endphp

<x-mobile-layout :title="'Pengumuman'" :subtitle="$announcements->total() . ' pengumuman'" :backUrl="route('dashboard')">
    <div class="p-4 space-y-3.5">

        <!-- SEARCH & FILTER CARD -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-2xs space-y-3">
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('announcements.index') }}" class="flex-1 flex items-center gap-2">
                    @if($activeCategory && $activeCategory !== 'all')
                        <input type="hidden" name="category" value="{{ $activeCategory }}">
                    @endif
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Cari pengumuman..."
                               class="w-full h-10 pl-8 pr-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-xs text-slate-800 dark:text-zinc-100 placeholder:text-slate-400 focus:outline-none focus:border-[#009846]">
                    </div>
                    <button type="submit" class="h-10 px-3.5 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold shrink-0 active:scale-95 transition-transform">
                        Cari
                    </button>
                </form>

                @if($canManage)
                    <a href="{{ route('announcements.create') }}"
                       class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1 shadow-sm shrink-0 active:scale-95 transition-transform">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Buat</span>
                    </a>
                @endif
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 no-scrollbar">
                @foreach($categories as $catKey => $catLabel)
                    @php
                        $isSelected = strtolower((string) $activeCategory) === $catKey;
                        $params = array_filter([
                            'category' => $catKey !== 'all' ? $catKey : null,
                            'search' => $searchQuery !== '' ? $searchQuery : null,
                        ]);
                    @endphp
                    <a href="{{ route('announcements.index', $params) }}"
                       class="px-3 py-1.5 rounded-full text-[11px] font-extrabold whitespace-nowrap transition-colors {{ $isSelected ? 'bg-[#009846] text-white shadow-xs' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                        {{ $catLabel }}
                    </a>
                @endforeach
            </div>
        </section>

        <!-- LIST -->
        <div class="space-y-2.5">
            @forelse($announcements as $ann)
                @include('mobile.partials.announcement-card', [
                    'ann' => $ann,
                    'compact' => false,
                    'canEdit' => $canManage && (!$ann->central_id || $isSuperAdmin),
                ])
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-10 px-6 text-center space-y-2">
                    <span class="w-11 h-11 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                        <i data-lucide="megaphone" class="w-5 h-5"></i>
                    </span>
                    <p class="text-xs font-extrabold text-slate-700 dark:text-zinc-200">
                        {{ $searchQuery !== '' || $activeCategory !== 'all' ? 'Tidak ada pengumuman yang cocok' : 'Belum ada pengumuman' }}
                    </p>
                    @if($searchQuery !== '' || $activeCategory !== 'all')
                        <a href="{{ route('announcements.index') }}" class="inline-block text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                            Reset filter
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $announcements->previousPageUrl() ?: '#' }}"
                   class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $announcements->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">
                    Sebelumnya
                </a>
                <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">
                    {{ $announcements->currentPage() }} / {{ $announcements->lastPage() }}
                </span>
                <a href="{{ $announcements->nextPageUrl() ?: '#' }}"
                   class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$announcements->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">
                    Berikutnya
                </a>
            </div>
        @endif
    </div>
</x-mobile-layout>
