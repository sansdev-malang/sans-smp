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
    </style>

    <div id="hrd-eval-consent-lock"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="hrd-eval-lock-title"
         class="text-left select-none">
        <div class="hrd-eval-lock-shell bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <!-- FORMAL INSTITUTIONAL HEADER -->
            <div class="shrink-0 px-5 sm:px-6 py-4 bg-slate-900 dark:bg-zinc-950 text-white border-b border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-widest text-emerald-400">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        Divisi HRD &bull; Pembinaan Pegawai
                    </span>
                    @if($pendingTotal > 1)
                        <span class="px-2 py-0.5 rounded-md bg-amber-400/15 text-amber-300 border border-amber-400/30 text-[10px] font-bold">
                            Catatan 1 dari {{ $pendingTotal }}
                        </span>
                    @endif
                </div>
                <h2 id="hrd-eval-lock-title" class="text-base sm:text-lg font-bold tracking-tight mt-1.5 text-white">
                    Informasi Hasil Pembinaan Mandiri
                </h2>
                <div class="mt-2 pt-2.5 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
                    <div class="truncate">
                        <span class="font-semibold text-white">{{ $empNameDisplay }}</span>
                        @if($empPosDisplay)
                            <span class="text-slate-400"> &bull; {{ $empPosDisplay }}</span>
                        @endif
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $isResolvedStatus ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                        {{ \App\Models\EmployeeEvaluation::STATUSES[$currentEval->status] ?? $currentEval->status }}
                    </span>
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
