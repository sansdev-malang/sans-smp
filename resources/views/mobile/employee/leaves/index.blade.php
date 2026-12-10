@php
    $selectedLeaveTypeId = (string) old('leave_type_id', '');
    $selectedLeaveTypeName = '';
    if ($selectedLeaveTypeId !== '' && isset($leaveTypes)) {
        $matchedLt = $leaveTypes->first(fn ($lt) => (string) $lt->id === $selectedLeaveTypeId);
        $selectedLeaveTypeName = $matchedLt?->name ?? '';
    }
    $leaveTypeOptions = isset($leaveTypes)
        ? $leaveTypes->map(fn ($lt) => ['id' => (string) $lt->id, 'name' => (string) $lt->name])->values()->all()
        : [];
@endphp

<x-mobile-layout :title="'Pengajuan Izin'" :subtitle="auth()->user()->name">
    <div class="p-4 space-y-4"
         x-data="{
            showAdd: {{ $errors->any() ? 'true' : 'false' }},
            showLeaveTypePicker: false,
            leaveTypeSearch: '',
            leaveTypeError: false,
            leaveTypesList: @js($leaveTypeOptions),
            leaveTypeId: @js($selectedLeaveTypeId),
            leaveTypeName: @js($selectedLeaveTypeName),
            statusFilter: 'all',
            startDate: '{{ old('start_date', date('Y-m-d')) }}',
            endDate: '{{ old('end_date', date('Y-m-d')) }}',
            attachmentName: '',
            submitting: false,
            get filteredLeaveTypes() {
                const q = this.leaveTypeSearch.trim().toLowerCase();
                if (!q) return this.leaveTypesList;
                return this.leaveTypesList.filter(lt => String(lt.name || '').toLowerCase().includes(q));
            },
            selectLeaveType(lt) {
                this.leaveTypeId = String(lt.id);
                this.leaveTypeName = String(lt.name);
                this.leaveTypeError = false;
                this.showLeaveTypePicker = false;
                this.leaveTypeSearch = '';
            },
            get durationDays() {
                if (!this.startDate || !this.endDate) return 0;
                const s = new Date(this.startDate + 'T00:00:00');
                const e = new Date(this.endDate + 'T00:00:00');
                if (isNaN(s) || isNaN(e) || e < s) return 0;
                return Math.floor((e - s) / 86400000) + 1;
            },
            openAddSheet() {
                this.submitting = false;
                this.leaveTypeError = false;
                this.showAdd = true;
            }
         }">

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                <div class="font-bold">Pengajuan belum dapat diproses:</div>
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- STATS HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Ringkasan Izin {{ date('Y') }}</span>
                    <p class="text-xl font-extrabold mt-0.5">{{ $stats['total_this_year'] ?? 0 }} Pengajuan Disetujui</p>
                </div>
                <button type="button" @click="openAddSheet()"
                        class="h-10 px-4 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm active:scale-95 transition shrink-0">
                    <i data-lucide="plus" class="w-4 h-4"></i> Ajukan
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Menunggu</span><span class="text-sm font-extrabold">{{ $stats['pending'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Disetujui</span><span class="text-sm font-extrabold">{{ $stats['approved'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Ditolak</span><span class="text-sm font-extrabold">{{ $stats['rejected'] ?? 0 }}</span></div>
            </div>
        </section>

        <!-- FILTER CHIPS -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 no-scrollbar">
            <button type="button" @click="statusFilter = 'all'"
                    :class="statusFilter === 'all' ? 'bg-[#009846] text-white shadow-2xs' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200/80 dark:border-zinc-800'"
                    class="px-3.5 h-8 rounded-full text-[11px] font-bold shrink-0 transition">Semua</button>
            <button type="button" @click="statusFilter = 'Pending'"
                    :class="statusFilter === 'Pending' ? 'bg-amber-500 text-white shadow-2xs' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200/80 dark:border-zinc-800'"
                    class="px-3.5 h-8 rounded-full text-[11px] font-bold shrink-0 transition">Menunggu</button>
            <button type="button" @click="statusFilter = 'Approved'"
                    :class="statusFilter === 'Approved' ? 'bg-[#009846] text-white shadow-2xs' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200/80 dark:border-zinc-800'"
                    class="px-3.5 h-8 rounded-full text-[11px] font-bold shrink-0 transition">Disetujui</button>
            <button type="button" @click="statusFilter = 'Rejected'"
                    :class="statusFilter === 'Rejected' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200/80 dark:border-zinc-800'"
                    class="px-3.5 h-8 rounded-full text-[11px] font-bold shrink-0 transition">Ditolak</button>
        </div>

        <!-- LIST -->
        <div class="space-y-3">
            @forelse($leaves as $leave)
                @php
                    $stBadge = match($leave->status) {
                        'Pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                        'Approved' => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        default => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                    };
                    $stLabel = match($leave->status) {
                        'Pending' => 'Menunggu',
                        'Approved' => 'Disetujui',
                        'Rejected' => 'Ditolak',
                        default => $leave->status,
                    };
                    $daysCount = ($leave->start_date && $leave->end_date)
                        ? \Carbon\Carbon::parse($leave->start_date)->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1
                        : 1;
                @endphp
                <div x-show="statusFilter === 'all' || statusFilter === '{{ $leave->status }}'"
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->leaveType->name ?? $leave->type }}</p>
                            <div class="flex items-center flex-wrap gap-1.5 mt-1 text-[11px] text-slate-500 dark:text-zinc-400">
                                <span>
                                    {{ optional(\Carbon\Carbon::parse($leave->start_date))->translatedFormat('d M Y') }}
                                    @if($leave->end_date && $leave->end_date != $leave->start_date)
                                        s/d {{ optional(\Carbon\Carbon::parse($leave->end_date))->translatedFormat('d M Y') }}
                                    @endif
                                </span>
                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300">{{ $daysCount }} Hari</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $stBadge }}">{{ $stLabel }}</span>
                    </div>

                    @if($leave->reason)
                        <p class="text-xs text-slate-600 dark:text-zinc-300 bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800">{{ $leave->reason }}</p>
                    @endif

                    @if(!empty($leave->approval_notes))
                        <div class="text-[11px] px-3 py-2 rounded-xl border {{ $leave->status === 'Rejected' ? 'bg-rose-50/70 dark:bg-rose-950/30 border-rose-200/70 dark:border-rose-900/50 text-rose-700 dark:text-rose-300' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/70 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                            <span class="font-bold">Catatan:</span> {{ $leave->approval_notes }}
                        </div>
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
                        <form method="POST" action="{{ route('my-leaves.destroy', $leave->id) }}" data-loading-text="Membatalkan pengajuan...">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Batalkan pengajuan izin ini?')"
                                    class="w-full h-9 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 text-xs font-bold active:scale-[0.99] transition">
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
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showAdd = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[90vh] overflow-y-auto space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Ajukan Izin / Cuti Baru</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Lengkapi detail izin sebelum mengirim pengajuan.</p>
                        </div>
                        <button type="button" @click="showAdd = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    @if($errors->any())
                        <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-0.5">
                            @foreach($errors->all() as $err)
                                <div>• {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('my-leaves.store') }}" enctype="multipart/form-data"
                          @submit="if (!leaveTypeId) { $event.preventDefault(); leaveTypeError = true; showLeaveTypePicker = true; return; } if (submitting) { $event.preventDefault(); return; } submitting = true;"
                          data-loading-text="Mengirim pengajuan izin..." class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Jenis Izin / Cuti <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="leave_type_id" :value="leaveTypeId">
                            <button type="button"
                                    @click="leaveTypeSearch = ''; showLeaveTypePicker = true"
                                    :class="leaveTypeError ? 'border-rose-400 dark:border-rose-600 ring-2 ring-rose-500/20' : (leaveTypeId ? 'border-[#009846]/50' : 'border-slate-200 dark:border-zinc-800')"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border flex items-center justify-between gap-2 text-left transition-all">
                                <span class="text-xs font-bold leading-snug"
                                      :class="leaveTypeId ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-zinc-500'"
                                      x-text="leaveTypeName || 'Pilih jenis izin / cuti'">Pilih jenis izin / cuti</span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <p x-show="leaveTypeError" x-cloak class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-1">Pilih jenis izin terlebih dahulu.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="mob-leave-start" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Tanggal Mulai <span class="text-rose-500">*</span></label>
                                <input id="mob-leave-start" type="date" name="start_date" x-model="startDate" @change="if(endDate < startDate) endDate = startDate" required
                                       class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                            </div>
                            <div>
                                <label for="mob-leave-end" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Tanggal Selesai <span class="text-rose-500">*</span></label>
                                <input id="mob-leave-end" type="date" name="end_date" x-model="endDate" :min="startDate" required
                                       class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                            </div>
                        </div>

                        <div x-show="durationDays > 0" class="flex items-center justify-between px-3.5 py-2 rounded-xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-900/50 text-xs">
                            <span class="font-semibold text-slate-600 dark:text-zinc-300">Total Durasi Kalender</span>
                            <span class="font-extrabold text-[#009846] dark:text-emerald-400" x-text="durationDays + ' Hari'"></span>
                        </div>

                        <div>
                            <label for="mob-leave-reason" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Alasan / Keterangan <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <textarea id="mob-leave-reason" name="reason" rows="3" placeholder="Tuliskan keperluan atau alasan izin..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">{{ old('reason') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Lampiran Pendukung <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <label for="mob-leave-attachment"
                                   :class="attachmentName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="attachmentName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="attachmentName || 'Ketuk untuk lampirkan surat / foto'"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate">Gambar dioptimasi otomatis • PDF/DOC maks. 5 MB</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="attachmentName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="mob-leave-attachment" type="file" name="attachment" data-leave-attachment accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"
                                   @change="attachmentName = $event.target.files?.[0]?.name || ''" class="sr-only">
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <button type="button" @click="showAdd = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold text-slate-700 dark:text-zinc-200">Batal</button>
                            <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                    class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 transition">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengajuan'">Kirim Pengajuan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- BOTTOM SHEET PICKER JENIS IZIN -->
        <template x-teleport="body">
            <div x-show="showLeaveTypePicker" x-cloak style="z-index: 10050;" class="fixed inset-0 flex items-end justify-center">
                <div @click="showLeaveTypePicker = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 max-h-[80vh] flex flex-col overflow-hidden shadow-2xl">
                    <div class="shrink-0 px-5 pt-3 pb-3 border-b border-slate-100 dark:border-zinc-800 space-y-2.5">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pilih Jenis Izin / Cuti</h3>
                            <button type="button" @click="showLeaveTypePicker = false"
                                    class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-600 dark:text-zinc-300">
                                Tutup
                            </button>
                        </div>
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input type="search" x-model="leaveTypeSearch" placeholder="Cari jenis izin..."
                                   class="w-full h-9 pl-9 pr-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-[#009846] focus:ring-0">
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto px-4 py-3 pb-7 space-y-1.5">
                        <template x-for="lt in filteredLeaveTypes" :key="lt.id">
                            <button type="button" @click="selectLeaveType(lt)"
                                    class="w-full px-3.5 py-3 rounded-2xl text-left text-xs font-bold flex items-center justify-between gap-3 transition-colors"
                                    :class="leaveTypeId === lt.id ? 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400 border border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 text-slate-700 dark:text-zinc-200 border border-slate-100 dark:border-zinc-800'">
                                <span class="leading-snug" x-text="lt.name"></span>
                                <span x-show="leaveTypeId === lt.id" class="text-[10px] font-extrabold shrink-0 px-2 py-0.5 rounded-full bg-[#009846]/15">Dipilih</span>
                            </button>
                        </template>
                        <div x-show="filteredLeaveTypes.length === 0" class="py-6 text-center text-xs text-slate-400 font-semibold">
                            Jenis izin tidak ditemukan.
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
    @include('partials.leave-attachment-optimizer')
</x-mobile-layout>
