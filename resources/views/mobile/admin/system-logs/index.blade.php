<x-mobile-layout title="Log Sistem" subtitle="Monitoring Error & Aktivitas" :backUrl="route('mobile.menu')">
    @php
        $errorCount = $levelStats['error'] + $levelStats['critical'] + $levelStats['emergency'] + $levelStats['alert'];
        $infoCount = $levelStats['info'] + $levelStats['debug'] + $levelStats['notice'];
    @endphp
    <div class="space-y-3.5">

        {{-- Summary & Actions --}}
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-slate-400">Total</p>
                <p class="text-base font-extrabold font-mono text-slate-900 dark:text-white">{{ number_format($levelStats['total']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-rose-500">Error</p>
                <p class="text-base font-extrabold font-mono text-rose-600">{{ number_format($errorCount) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-amber-500">Warning</p>
                <p class="text-base font-extrabold font-mono text-amber-600">{{ number_format($levelStats['warning']) }}</p>
            </div>
        </div>

        @if($selectedFile && $selectedFile['raw_size'] > 0)
            <div class="flex gap-2">
                <a href="{{ route('system-logs.download', ['file' => $selectedFileName]) }}"
                    class="flex-1 h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#009846]"></i>
                    <span>Unduh ({{ $selectedFile['size'] }})</span>
                </a>
                <form action="{{ route('system-logs.clear', ['file' => $selectedFileName]) }}" method="POST" onsubmit="return confirm('Kosongkan berkas log {{ $selectedFileName }}?')">
                    @csrf
                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-rose-600 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Bersihkan</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- File & Search Filter --}}
        <form method="GET" action="{{ route('system-logs.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <input type="hidden" name="level" value="{{ $filterLevel }}">
            @if(count($files) > 1)
                <select name="file" onchange="this.form.submit()" class="w-full h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    @foreach($files as $f)
                        <option value="{{ $f['name'] }}" {{ $selectedFileName === $f['name'] ? 'selected' : '' }}>{{ $f['name'] }} ({{ $f['size'] }})</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" name="file" value="{{ $selectedFileName }}">
            @endif
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ $searchKeyword }}" placeholder="Cari pesan error / stack trace..."
                    class="flex-1 h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#009846] text-white text-xs font-semibold">Cari</button>
            </div>
        </form>

        {{-- Level Filter Chips --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            @foreach([
                'all' => 'Semua',
                'error_critical' => 'Error',
                'warning' => 'Warning',
                'info' => 'Info',
                'debug' => 'Debug',
            ] as $lvlKey => $lvlLabel)
                <a href="{{ route('system-logs.index', array_merge(request()->except('level', 'page'), ['level' => $lvlKey])) }}"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 {{ $filterLevel === $lvlKey ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800' }}">
                    {{ $lvlLabel }}
                </a>
            @endforeach
        </div>

        {{-- Log Entries --}}
        <div class="space-y-2.5">
            @forelse($paginatedEntries as $entry)
                @php
                    $lvl = strtoupper($entry['level']);
                    $isErr = in_array($lvl, ['ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT']);
                    $isWarn = $lvl === 'WARNING';
                @endphp
                <div x-data="{ open: false }" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $isErr ? 'bg-rose-50 text-rose-700' : ($isWarn ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700') }}">
                            {{ $lvl }}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400">{{ $entry['timestamp'] }}</span>
                    </div>
                    <p class="text-[11px] font-mono text-slate-800 dark:text-slate-200 break-words leading-relaxed">{{ $entry['message'] }}</p>
                    @if(!empty($entry['stack_trace']))
                        <button type="button" @click="open = !open" class="text-[11px] font-semibold text-[#009846] cursor-pointer">
                            <span x-text="open ? 'Sembunyikan Trace' : 'Lihat Stack Trace'"></span>
                        </button>
                        <pre x-show="open" x-cloak class="p-2.5 rounded-xl bg-slate-950 text-slate-200 text-[10px] font-mono overflow-x-auto max-h-60 whitespace-pre-wrap">{{ $entry['stack_trace'] }}</pre>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Log sistem bersih atau tidak cocok dengan filter.
                </div>
            @endforelse
        </div>

        @if($paginatedEntries->hasPages())
            <div class="pt-1">{{ $paginatedEntries->appends(request()->query())->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
