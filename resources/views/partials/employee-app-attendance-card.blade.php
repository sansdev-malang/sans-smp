@php
    $appWin = is_array($appAttendanceState['window'] ?? null) ? $appAttendanceState['window'] : [];
    $appAtt = is_array($appAttendanceState['attendance'] ?? null) ? $appAttendanceState['attendance'] : [];
    $isAppOpen = !empty($appWin['is_open']) && !empty($myEmployee);
    $isMobileVariant = ($variant ?? 'desktop') === 'mobile';
@endphp

@if($isAppOpen)
    @php
        $hasIn = !empty($appAtt['has_checked_in']);
        $hasOut = !empty($appAtt['has_checked_out']);
        $allowInWin = !empty($appWin['allow_checkin']);
        $allowOutWin = !empty($appWin['allow_checkout']);
        $canInNow = $allowInWin && !$hasIn;
        $canOutNow = $allowOutWin && !$hasOut;
        $anyCanSubmit = $canInNow || $canOutNow;
        $remMinutes = $appWin['remaining_minutes'] ?? null;
        $remText = $remMinutes !== null
            ? ($remMinutes >= 60 ? floor((int) $remMinutes / 60) . 'j ' . ((int) $remMinutes % 60) . 'm' : ((int) $remMinutes) . ' menit')
            : null;
    @endphp

    @if($isMobileVariant)
        <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-2.5">
            <div class="p-3 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-extrabold text-emerald-900 dark:text-emerald-200 leading-tight">
                                Presensi Aplikasi Dibuka
                            </p>
                            <p class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300 mt-0.5 truncate">
                                Mode: {{ $appWin['mode_label'] ?? 'Check-In & Check-Out' }}@if(!empty($appWin['end_at_formatted'])) • s/d {{ $appWin['end_at_formatted'] }}@endif
                            </p>
                        </div>
                    </div>
                    @if($remText)
                        <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-zinc-900 text-[10px] font-extrabold font-mono text-emerald-700 dark:text-emerald-300 shrink-0">
                            {{ $remText }}
                        </span>
                    @endif
                </div>

                @if(!empty($appWin['notes']))
                    <p class="text-[10.5px] text-emerald-800/90 dark:text-emerald-300/90 italic">
                        Keterangan: "{{ $appWin['notes'] }}"
                    </p>
                @endif

                <form method="POST" action="{{ route('dashboard.app-attendance') }}" class="space-y-2 pt-0.5">
                    @csrf
                    @if($anyCanSubmit)
                        <input type="text" name="notes" maxlength="255" placeholder="Catatan opsional (mis: Hadir di unit)"
                               class="w-full h-9 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-zinc-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                    @endif

                    <div class="{{ ($allowInWin && $allowOutWin) ? 'grid grid-cols-2 gap-2' : 'space-y-2' }}">
                        @if($allowInWin)
                            @if($canInNow)
                                <button type="submit" name="check_type" value="in"
                                        class="w-full h-10 px-3 rounded-xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition-all">
                                    <i data-lucide="log-in" class="w-4 h-4 shrink-0"></i>
                                    <span class="truncate">Check-In</span>
                                </button>
                            @else
                                <button type="button" disabled aria-disabled="true"
                                        class="w-full h-10 px-3 rounded-xl bg-slate-200/80 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 text-[11px] font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span class="truncate">Masuk {{ $appAtt['check_in_time'] ?? '-' }}</span>
                                </button>
                            @endif
                        @endif

                        @if($allowOutWin)
                            @if($canOutNow)
                                <button type="submit" name="check_type" value="out"
                                        class="w-full h-10 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition-all">
                                    <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                                    <span class="truncate">Check-Out</span>
                                </button>
                            @else
                                <button type="button" disabled aria-disabled="true"
                                        class="w-full h-10 px-3 rounded-xl bg-slate-200/80 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 text-[11px] font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span class="truncate">Pulang {{ $appAtt['check_out_time'] ?? '-' }}</span>
                                </button>
                            @endif
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @else
        <!-- DESKTOP BANNER CARD -->
        <section class="bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-700/80 ring-2 ring-emerald-500/10 rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                        <i data-lucide="smartphone" class="w-4.5 h-4.5"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Presensi Pegawai via Aplikasi</h3>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 text-[10px] font-extrabold uppercase">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                {{ $appWin['mode_label'] ?? 'Check-In & Check-Out' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            @if(!empty($appWin['end_at_formatted']))
                                Berlaku sampai <strong class="font-mono text-slate-700 dark:text-slate-200">{{ $appWin['end_at_formatted'] }}</strong>
                                @if($remText) (sisa ~{{ $remText }}) @endif
                            @else
                                Akses presensi aplikasi sedang aktif.
                            @endif
                            @if(!empty($appWin['notes']))
                                &bull; <span class="italic">"{{ $appWin['notes'] }}"</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs shrink-0">
                    <div class="px-3 py-1.5 rounded-xl border {{ $hasIn ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' : 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-slate-500' }}">
                        <span class="text-[10px] font-bold uppercase block leading-none">Masuk</span>
                        <span class="font-mono font-bold mt-0.5 block">{{ $appAtt['check_in_time'] ?? '-' }}</span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl border {{ $hasOut ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' : 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-slate-500' }}">
                        <span class="text-[10px] font-bold uppercase block leading-none">Pulang</span>
                        <span class="font-mono font-bold mt-0.5 block">{{ $appAtt['check_out_time'] ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('dashboard.app-attendance') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
                @csrf
                @if($anyCanSubmit)
                    <input type="text" name="notes" maxlength="255" placeholder="Catatan opsional (mis: Hadir di unit / Listrik padam)"
                           class="flex-1 h-10 px-3.5 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-slate-100 focus:outline-none focus:border-emerald-500">
                @endif

                <div class="flex flex-wrap items-center gap-2 shrink-0 {{ !$anyCanSubmit ? 'w-full justify-end' : '' }}">
                    @if($allowInWin)
                        @if($canInNow)
                            <button type="submit" name="check_type" value="in"
                                    class="h-10 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                <i data-lucide="log-in" class="w-4 h-4"></i>
                                <span>Check-In (Masuk)</span>
                            </button>
                        @else
                            <button type="button" disabled aria-disabled="true"
                                    class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                <span>Sudah Check-In ({{ $appAtt['check_in_time'] ?? '-' }})</span>
                            </button>
                        @endif
                    @endif

                    @if($allowOutWin)
                        @if($canOutNow)
                            <button type="submit" name="check_type" value="out"
                                    class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Check-Out (Pulang)</span>
                            </button>
                        @else
                            <button type="button" disabled aria-disabled="true"
                                    class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                <span>Sudah Check-Out ({{ $appAtt['check_out_time'] ?? '-' }})</span>
                            </button>
                        @endif
                    @endif
                </div>
            </form>
        </section>
    @endif
@endif
