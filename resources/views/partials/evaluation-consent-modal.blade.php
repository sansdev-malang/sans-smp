@if(!empty($pendingHrdEvaluations) && $pendingHrdEvaluations->isNotEmpty())
    @php
        $evalQueue = $pendingHrdEvaluations->values();
        $currentEval = $evalQueue->first();
        $pendingTotal = $evalQueue->count();
        $isResolvedStatus = ($currentEval->status ?? '') === 'resolved';
        $loggedUser = auth()->user();
        $empObj = $loggedUser?->employee;
        $empNameDisplay = $empObj?->name ?? $loggedUser?->name ?? 'Pegawai';
        $empPosDisplay = $empObj?->position ?? ($empObj?->employeeType?->name ?? null);
        $empNiyDisplay = $empObj?->niy ?? null;
        $empPhotoUrl = $empObj?->photo_url ?? null;
        $unitCodeLabel = strtoupper((string) config('app.school_unit', 'UNIT'));
        $cleanInitName = trim((string) explode(',', (string) $empNameDisplay)[0]);
        $initWords = preg_split('/\s+/u', $cleanInitName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $empInitials = count($initWords) >= 2
            ? strtoupper(mb_substr($initWords[0], 0, 1) . mb_substr($initWords[1], 0, 1))
            : strtoupper(mb_substr($cleanInitName !== '' ? $cleanInitName : 'PG', 0, 2));
    @endphp
    <style>
        html.hrd-eval-locked, body.hrd-eval-locked {
            overflow: hidden !important;
            height: 100% !important;
            touch-action: none !important;
        }
        #hrd-eval-consent-lock {
            position: fixed;
            inset: 0;
            z-index: 2147483000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(2, 6, 23, 0.86);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        #hrd-eval-consent-lock .hrd-eval-lock-shell {
            width: 100%;
            max-width: 38rem;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
            border-radius: 1.25rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
        }
        #hrd-eval-consent-lock .hrd-eval-scroll {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        @keyframes hrdEvalPulseRing {
            0% { transform: scale(0.95); opacity: 0.75; }
            70%, 100% { transform: scale(2.15); opacity: 0; }
        }
        .hrd-eval-pulse-dot {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 8px;
            height: 8px;
            flex-shrink: 0;
        }
        .hrd-eval-pulse-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background-color: currentColor;
            animation: hrdEvalPulseRing 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        .hrd-eval-pulse-core {
            position: relative;
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background-color: currentColor;
        }
    </style>

    <div id="hrd-eval-consent-lock"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="hrd-eval-lock-title"
         class="text-left select-none">
        <div class="hrd-eval-lock-shell bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <!-- PROFILE HEADER WITH PHOTO -->
            <div class="shrink-0 px-5 sm:px-6 py-4 bg-slate-50/90 dark:bg-zinc-950/80 border-b border-slate-200 dark:border-zinc-800 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-wider text-[#009846] dark:text-emerald-400 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Pembinaan Pegawai</span>
                    </span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($pendingTotal > 1)
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-[10px] font-bold whitespace-nowrap">
                                1 / {{ $pendingTotal }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap {{ $isResolvedStatus ? 'bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' }}"
                              style="border: 1px solid {{ $isResolvedStatus ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.42)' }};">
                            @if(!$isResolvedStatus)
                                <span class="hrd-eval-pulse-dot" aria-hidden="true">
                                    <span class="hrd-eval-pulse-ring"></span>
                                    <span class="hrd-eval-pulse-core"></span>
                                </span>
                            @else
                                <span class="hrd-eval-pulse-core" aria-hidden="true"></span>
                            @endif
                            <span>{{ \App\Models\EmployeeEvaluation::STATUSES[$currentEval->status] ?? $currentEval->status }}</span>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 min-w-0">
                    @if(!empty($empPhotoUrl))
                        <img src="{{ $empPhotoUrl }}" alt="Foto {{ $empNameDisplay }}"
                             onerror="this.style.display='none'; if (this.nextElementSibling) this.nextElementSibling.style.display='flex';"
                             class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-slate-200 dark:border-zinc-700 shadow-2xs shrink-0">
                        <div style="display: none;"
                             class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-base items-center justify-center shrink-0 border border-emerald-200/60 dark:border-emerald-800/40">
                            {{ $empInitials }}
                        </div>
                    @else
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-base flex items-center justify-center shrink-0 border border-emerald-200/60 dark:border-emerald-800/40">
                            {{ $empInitials }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-slate-200/70 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-[9.5px] font-extrabold uppercase">
                            Unit {{ $unitCodeLabel }}
                        </span>
                        <h2 id="hrd-eval-lock-title" class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900 dark:text-white truncate mt-0.5">
                            {{ $empNameDisplay }}
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                            {{ $empNiyDisplay ? 'NIY: ' . $empNiyDisplay . ($empPosDisplay ? ' • ' : '') : '' }}{{ $empPosDisplay ?? '' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- CLEAN STRUCTURED DOCUMENT BODY (NO NESTED CARDS) -->
            <div class="hrd-eval-scroll px-5 sm:px-6 py-4 space-y-4 text-xs select-text">
                <div class="border-l-2 border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 pl-3 pr-3 py-2 text-[11.5px] text-amber-900 dark:text-amber-200 leading-relaxed">
                    Untuk membuka kembali akses ke seluruh menu aplikasi, harap baca catatan hasil pembinaan mandiri dari HRD berikut lalu tekan tombol <strong>Paham &amp; Setuju</strong>.
                </div>

                <!-- METADATA LINE -->
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 py-2 border-y border-slate-100 dark:border-zinc-800 text-[11.5px]">
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Pembinaan</dt>
                        <dd class="font-semibold text-slate-900 dark:text-zinc-100 mt-0.5">{{ $currentEval->evaluation_date?->translatedFormat('d F Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Pembina / HRD</dt>
                        <dd class="font-semibold text-slate-900 dark:text-zinc-100 mt-0.5">{{ $currentEval->creator_name ?? 'HRD' }}</dd>
                    </div>
                </dl>

                <!-- STRUCTURED EVALUATION DETAILS -->
                <dl class="divide-y divide-slate-100 dark:divide-zinc-800">
                    <div class="pb-3.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Kasus / Pokok Permasalahan</dt>
                        <dd class="mt-1 text-[13px] font-semibold text-slate-900 dark:text-white whitespace-pre-line leading-relaxed">{{ $currentEval->case_title }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Hasil Evaluasi &amp; Pembinaan Mandiri</dt>
                        <dd class="mt-1 text-xs sm:text-[13px] text-slate-700 dark:text-zinc-300 whitespace-pre-line leading-relaxed">{{ $currentEval->evaluation_result }}</dd>
                    </div>
                    <div class="pt-3.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Tindak Lanjut</dt>
                        <dd class="mt-1 text-xs sm:text-[13px] text-slate-700 dark:text-zinc-300 whitespace-pre-line leading-relaxed">{{ $currentEval->follow_up }}</dd>
                    </div>
                </dl>
            </div>

            <!-- FOOTER ACKNOWLEDGE ACTION -->
            <form method="POST"
                  data-no-loader="true"
                  action="{{ route('employee-evaluations.acknowledge', $currentEval->id) }}"
                  onsubmit="const btn = document.getElementById('hrd-eval-ack-btn'); if (btn) { btn.disabled = true; btn.querySelector('span').textContent = 'Menyimpan Konfirmasi...'; }"
                  class="shrink-0 px-5 sm:px-6 py-4 bg-slate-50 dark:bg-zinc-950/90 border-t border-slate-200 dark:border-zinc-800 space-y-2.5">
                @csrf
                <p class="text-[11px] text-slate-500 dark:text-zinc-400 leading-snug">
                    Dengan menekan tombol di bawah ini, saya menyatakan telah membaca, memahami, dan menyetujui catatan pembinaan di atas.
                </p>
                <button type="submit" id="hrd-eval-ack-btn"
                        class="w-full h-11 rounded-xl bg-[#009846] hover:bg-emerald-700 active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-md shadow-[#009846]/20 flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-60">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>Paham &amp; Setuju</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        (function lockAppBehindEvaluationModal() {
            const modal = document.getElementById('hrd-eval-consent-lock');
            if (!modal) return;

            document.documentElement.classList.add('hrd-eval-locked');
            document.body.classList.add('hrd-eval-locked');

            Array.from(document.body.children).forEach((el) => {
                if (el !== modal && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE') {
                    el.setAttribute('inert', '');
                    el.setAttribute('aria-hidden', 'true');
                }
            });

            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            }, true);
        })();
    </script>
@endif
