@php
    $isExecutive = auth()->user()?->isExecutive() ?? false;
@endphp

<x-mobile-layout :title="'Izin & Cuti Pegawai'" :subtitle="$pendingCount . ' menunggu approval'">
    <div class="p-4 space-y-4" x-data="{ showAdd: false, rejectModal: false, rejectId: '', rejectName: '' }">

        <!-- STATS HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Persetujuan Izin Staf</span>
                    <p class="text-2xl font-extrabold mt-0.5">{{ $pendingCount }} Menunggu</p>
                </div>
                @if(!$isExecutive)
                    <button type="button" @click="showAdd = true" class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm">
                        <i data-lucide="plus" class="w-4 h-4"></i> Input
                    </button>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Diproses</span><span class="text-sm font-extrabold">{{ $processedCount }} Izin</span></div>
                <div><span class="block text-[10px] text-emerald-100">Tingkat Approval</span><span class="text-sm font-extrabold">{{ $approvalRate }}%</span></div>
            </div>
        </section>

        <!-- LEAVES LIST -->
        <div class="space-y-3">
            @forelse($paginatedLeaves as $leave)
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
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->employee->name ?? 'Pegawai' }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                {{ $leave->leaveType->name ?? $leave->type }} &bull; {{ optional(\Carbon\Carbon::parse($leave->start_date))->translatedFormat('d M Y') }}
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

                    @if($leave->status === 'Pending' && !$isExecutive)
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <form method="POST" action="{{ route('leaves.approve', $leave->id) }}">
                                @csrf
                                <button type="submit" onclick="return confirm('Setujui pengajuan izin {{ addslashes($leave->employee->name ?? 'pegawai') }}?')"
                                        class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">
                                    Setujui
                                </button>
                            </form>
                            <button type="button"
                                    @click="rejectId = {{ $leave->id }}; rejectName = @js($leave->employee->name ?? 'Pegawai'); rejectModal = true;"
                                    class="w-full h-10 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 border border-rose-200 dark:border-rose-900/60 text-xs font-extrabold">
                                Tolak
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada pengajuan izin pegawai.
                </div>
            @endforelse
        </div>

        @if(method_exists($paginatedLeaves, 'hasPages') && $paginatedLeaves->hasPages())
            <div class="pt-2">{{ $paginatedLeaves->links() }}</div>
        @endif

        <!-- BOTTOM SHEET ADD LEAVE -->
        <div x-show="showAdd" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAdd = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Input Izin / Cuti Pegawai</h3>
                <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="employee_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                    <select name="leave_type_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Jenis Izin --</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="date" name="end_date" value="{{ date('Y-m-d') }}" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <textarea name="reason" rows="2" placeholder="Keterangan..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Berkas Lampiran (Opsional)</label>
                        <input type="file" name="attachment" data-leave-attachment accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx" class="w-full text-xs text-slate-500">
                        <span class="text-[10px] text-slate-400 block mt-1">Gambar bebas ukuran (dioptimasi otomatis). PDF/DOC maks. 5MB.</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showAdd = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan</button>
                    </div>
                </form>
                @include('partials.leave-attachment-optimizer')
            </div>
        </div>

        <!-- BOTTOM SHEET REJECT -->
        <div x-show="rejectModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="rejectModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tolak Izin: <span x-text="rejectName"></span></h3>
                <form method="POST" :action="'{{ url('/leaves') }}/' + rejectId + '/reject'" class="space-y-3">
                    @csrf
                    <textarea name="notes" rows="3" required placeholder="Alasan penolakan..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="rejectModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-rose-600 text-white text-xs font-extrabold">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
