<x-mobile-layout :title="'Detail Pengumuman'" :subtitle="ucfirst($announcement->category ?? 'Umum')" :backUrl="route('announcements.index')">
    <div class="p-4 space-y-4">
        <article class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 shadow-2xs space-y-3">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#009846]/12 text-[#009846]">
                {{ $announcement->category ?? 'Umum' }}
            </span>
            <h1 class="text-base font-extrabold text-slate-900 dark:text-white leading-snug">{{ $announcement->title }}</h1>
            <p class="text-[11px] text-slate-400">{{ optional($announcement->created_at)->translatedFormat('d M Y, H:i') }} WIB</p>

            <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 text-xs text-slate-700 dark:text-zinc-200 leading-relaxed prose prose-sm max-w-none dark:prose-invert">
                {!! $announcement->content !!}
            </div>

            @if($announcement->attachment)
                <a href="{{ route('announcements.download', $announcement) }}"
                   class="mt-3 w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2">
                    <i data-lucide="download" class="w-4 h-4"></i> Unduh Lampiran
                </a>
            @endif
        </article>
    </div>
</x-mobile-layout>
