@php $canManage = auth()->user() && auth()->user()->isAdmin(); @endphp

<x-mobile-layout :title="'Papan Pengumuman'" :subtitle="$announcements->total() . ' pengumuman'">
    <div class="p-4 space-y-4">

        @if($canManage)
            <div class="flex justify-end">
                <a href="{{ route('announcements.create') }}" class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Buat Pengumuman
                </a>
            </div>
        @endif

        <div class="space-y-3">
            @forelse($announcements as $ann)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('announcements.show', $ann) }}" class="min-w-0 flex-1">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $ann->category === 'penting' ? 'bg-rose-100 text-rose-700' : 'bg-[#009846]/12 text-[#009846]' }}">
                                {{ $ann->category ?? 'Umum' }}
                            </span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $ann->title }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1 line-clamp-2">
                                {{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags(str_replace('&nbsp;', ' ', $ann->content)), ENT_QUOTES, 'UTF-8'), 120) }}
                            </p>
                            <p class="text-[10px] text-slate-400 mt-1.5">{{ optional($ann->created_at)->translatedFormat('d M Y, H:i') }}</p>
                        </a>
                        @if($canManage && (!$ann->central_id || auth()->user()->hasRole('super_admin')))
                            <a href="{{ route('announcements.edit', $ann) }}" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-600 flex items-center justify-center shrink-0">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada pengumuman internal.
                </div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="pt-2">{{ $announcements->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
