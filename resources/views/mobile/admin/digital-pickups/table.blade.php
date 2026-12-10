@forelse($studentList as $item)
    @php
        $st = $item->student;
        $pickup = $item->pickup;
        $status = $item->status;
        $badge = match($status) {
            'called' => ['bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300', 'Dipanggil'],
            'pending' => ['bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300', 'Siap Jemput'],
            'completed' => ['bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400', 'Selesai'],
            'cancelled' => ['bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300', 'Dibatalkan'],
            default => ['bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300', 'Belum'],
        };
    @endphp
    <div class="bg-white dark:bg-zinc-900 border {{ $status === 'called' ? 'border-amber-400 ring-2 ring-amber-400/20' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-3xl p-4 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                @if(!empty($st->student_photo_url))
                    <img src="{{ $st->student_photo_url }}" alt="Foto {{ $st->full_name }}"
                         data-photo-popup data-photo-name="{{ $st->full_name }}" data-photo-meta="NIS {{ $st->nis ?? '-' }}"
                         class="w-10 h-10 rounded-2xl object-cover shrink-0 cursor-pointer">
                @else
                    <div class="w-10 h-10 rounded-2xl {{ ($st->gender ?? 'L') === 'P' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300' : 'bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' }} font-extrabold text-xs flex items-center justify-center shrink-0">
                        {{ $st->avatar_initials ?? strtoupper(substr($st->full_name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate">
                        NIS {{ $st->nis ?? '-' }}
                        @if($pickup && $pickup->picker_name)
                            &bull; Penjemput: <strong class="text-slate-700 dark:text-zinc-200">{{ $pickup->picker_name }}</strong>
                        @endif
                    </p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $badge[0] }}">
                {{ $badge[1] }}
            </span>
        </div>

        @if($pickup && $pickup->notes)
            <p class="text-[11px] text-slate-600 dark:text-zinc-300 bg-slate-50 dark:bg-zinc-950 px-3 py-2 rounded-2xl border border-slate-100 dark:border-zinc-800">
                {{ $pickup->notes }}
            </p>
        @endif

        <div class="grid grid-cols-3 gap-2 pt-1">
            @if($status !== 'completed')
                <button type="button"
                        onclick="pickupQuickAction('call', {{ $st->id }}, {{ $pickup?->id ?? 'null' }})"
                        class="h-10 rounded-2xl bg-amber-500 hover:bg-amber-600 active:scale-95 text-white text-xs font-extrabold flex items-center justify-center gap-1 transition-all">
                    <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                    <span>Panggil</span>
                </button>
                <button type="button"
                        onclick="pickupQuickAction('complete', {{ $st->id }}, {{ $pickup?->id ?? 'null' }})"
                        class="h-10 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-95 text-white text-xs font-extrabold flex items-center justify-center gap-1 transition-all">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    <span>Selesai</span>
                </button>
            @else
                <div class="col-span-2 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400 text-[11px] font-bold flex items-center justify-center gap-1.5">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Dijemput {{ $pickup?->completed_at ? \Carbon\Carbon::parse($pickup->completed_at)->format('H:i') : '' }}</span>
                </div>
            @endif

            @if($pickup)
                <button type="button"
                        onclick="pickupQuickAction('reset', {{ $st->id }}, {{ $pickup->id }})"
                        class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center gap-1 active:scale-95">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
            @else
                <button type="button"
                        onclick="pickupQuickAction('cancel', {{ $st->id }}, null)"
                        class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 text-slate-500 dark:text-zinc-400 text-xs font-bold flex items-center justify-center gap-1 active:scale-95">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    <span>Lewati</span>
                </button>
            @endif
        </div>
    </div>
@empty
    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400">
        <i data-lucide="car" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
        <p class="text-xs font-bold">Tidak ada data siswa untuk filter ini.</p>
    </div>
@endforelse
