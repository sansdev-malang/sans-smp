<x-mobile-layout :title="'Pengajuan Izin Saya'" :subtitle="auth()->user()->name">
    <div class="p-4 space-y-4" x-data="{ showAdd: {{ $errors->any() ? 'true' : 'false' }}, startDate: '{{ old('start_date', date('Y-m-d')) }}', endDate: '{{ old('end_date', date('Y-m-d')) }}' }">

        <!-- STATS HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Ringkasan Izin {{ date('Y') }}</span>
                    <p class="text-2xl font-extrabold mt-0.5">{{ $stats['total_this_year'] ?? 0 }} Hari Disetujui</p>
                </div>
                <button type="button" @click="showAdd = true"
                        class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Ajukan
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Menunggu</span><span class="text-sm font-extrabold">{{ $stats['pending'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Disetujui</span><span class="text-sm font-extrabold">{{ $stats['approved'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Ditolak</span><span class="text-sm font-extrabold">{{ $stats['rejected'] ?? 0 }}</span></div>
            </div>
        </section>

        <!-- LIST -->
        <div class="space-y-3">
            @forelse($leaves as $leave)
                @php
                    $stBadge = match($leave->status) {
                        'Pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                        'Approved' => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        default => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                    };
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->leaveType->name ?? $leave->type }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                {{ optional(\Carbon\Carbon::parse($leave->start_date))->translatedFormat('d M Y') }}
                                @if($leave->end_date && $leave->end_date != $leave->start_date)
                                    s/d {{ optional(\Carbon\Carbon::parse($leave->end_date))->translatedFormat('d M Y') }}
                                @endif
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $stBadge }}">{{ $leave->status }}</span>
                    </div>

                    @if($leave->reason)
                        <p class="text-xs text-slate-600 dark:text-zinc-300 bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800">{{ $leave->reason }}</p>
                    @endif

                    @php
                        $rawAtt = trim((string) ($leave->attachment ?? ''));
                        $attUrl = $rawAtt !== ''
                            ? (preg_match('#^https?://#i', $rawAtt) ? $rawAtt : (str_starts_with(ltrim($rawAtt, '/'), 'storage/') ? '/' . ltrim($rawAtt, '/') : '/storage/' . ltrim($rawAtt, '/')))
                            : null;
                        $isImageAtt = $attUrl && preg_match('/\.(jpe?g|png|webp|gif)(\?.*)?$/i', $attUrl);
                    @endphp
                    @if($attUrl)
                        <div class="space-y-2">
                            @if($isImageAtt)
                                <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                                    <img src="{{ $attUrl }}" alt="Lampiran Izin" loading="lazy" class="w-full max-h-44 object-cover">
                                </a>
                            @endif
                            <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#009846]/10 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400 border border-[#009846]/20 text-[11px] font-extrabold active:scale-95 transition-transform">
                                <i data-lucide="paperclip" class="w-3.5 h-3.5 shrink-0"></i>
                                <span>Lihat Lampiran</span>
                                <i data-lucide="external-link" class="w-3 h-3 shrink-0 opacity-75"></i>
                            </a>
                        </div>
                    @endif

                    @if($leave->status === 'Pending')
                        <form method="POST" action="{{ route('my-leaves.destroy', $leave->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Batalkan pengajuan izin ini?')"
                                    class="w-full h-9 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-xs font-bold">
                                Batalkan Pengajuan
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada riwayat pengajuan izin.
                </div>
            @endforelse
        </div>

        @if(method_exists($leaves, 'hasPages') && $leaves->hasPages())
            <div class="pt-2">{{ $leaves->links() }}</div>
        @endif

        <!-- BOTTOM SHEET AJUKAN IZIN -->
        <div x-show="showAdd" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAdd = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Ajukan Izin / Cuti Baru</h3>
                <form method="POST" action="{{ route('my-leaves.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="leave_type_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Jenis Izin / Cuti --</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}" @selected(old('leave_type_id') == $lt->id)>{{ $lt->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Tanggal Mulai</label>
                            <input type="date" name="start_date" x-model="startDate" @change="if(endDate < startDate) endDate = startDate" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Tanggal Selesai</label>
                            <input type="date" name="end_date" x-model="endDate" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        </div>
                    </div>
                    <textarea name="reason" rows="3" placeholder="Alasan / keterangan izin..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">{{ old('reason') }}</textarea>
                    <div>
                        <input type="file" name="attachment" data-leave-attachment accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx" class="w-full text-xs text-slate-500">
                        <span class="text-[10px] text-slate-400 block mt-1">Gambar bebas ukuran (dioptimasi otomatis). PDF/DOC maks. 5MB.</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showAdd = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('partials.leave-attachment-optimizer')
</x-mobile-layout>
