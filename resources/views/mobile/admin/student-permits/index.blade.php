<x-mobile-layout :title="'Izin Siswa Digital'" :subtitle="$pendingCount . ' menunggu persetujuan'">
    <div class="p-4 space-y-4" x-data="{ rejectModal: false, rejectUrl: '', rejectStudent: '' }">

        <!-- FILTERS -->
        <form method="GET" action="{{ route('student-permits.index') }}" class="grid grid-cols-2 gap-2">
            <select name="classroom_id" onchange="this.form.submit()"
                    class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                <option value="">Semua Rombel</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()"
                    class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                <option value="pending" @selected($statusFilter === 'pending')>Menunggu ({{ $pendingCount }})</option>
                <option value="approved" @selected($statusFilter === 'approved')>Disetujui</option>
                <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
            </select>
        </form>

        <!-- PERMIT LIST -->
        <div class="space-y-3">
            @forelse($permits as $permit)
                @php
                    $stClass = match($permit->status) {
                        'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                        'approved' => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                        default => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                    };
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $permit->student?->full_name ?? 'Siswa' }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                {{ $permit->classroom?->name ?? '-' }} &bull;
                                <strong class="uppercase">{{ $permit->type }}</strong>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $stClass }}">
                            {{ ucfirst($permit->status) }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 dark:text-zinc-300 bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800 space-y-2">
                        <p class="font-bold text-slate-800 dark:text-white">
                            {{ optional($permit->start_date)->translatedFormat('d M Y') }}
                            @if($permit->end_date && $permit->end_date != $permit->start_date)
                                s/d {{ optional($permit->end_date)->translatedFormat('d M Y') }}
                            @endif
                        </p>
                        <p>{{ $permit->reason }}</p>
                        @php
                            $rawPermitAtt = trim((string) ($permit->attachment_path ?? ''));
                            $permitAttUrl = $rawPermitAtt !== ''
                                ? (preg_match('#^https?://#i', $rawPermitAtt) ? $rawPermitAtt : (str_starts_with(ltrim($rawPermitAtt, '/'), 'storage/') ? '/' . ltrim($rawPermitAtt, '/') : '/storage/' . ltrim($rawPermitAtt, '/')))
                                : null;
                            $isImagePermitAtt = $permitAttUrl && preg_match('/\.(jpe?g|png|webp|gif)(\?.*)?$/i', $permitAttUrl);
                        @endphp
                        @if($permitAttUrl)
                            <div class="space-y-2 pt-1">
                                @if($isImagePermitAtt)
                                    <a href="{{ $permitAttUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                        <img src="{{ $permitAttUrl }}" alt="Lampiran Izin" loading="lazy" class="w-full max-h-44 object-cover">
                                    </a>
                                @endif
                                <a href="{{ $permitAttUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#009846]/10 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400 border border-[#009846]/20 text-[11px] font-extrabold active:scale-95 transition-transform">
                                    <i data-lucide="paperclip" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>Lihat Lampiran</span>
                                    <i data-lucide="external-link" class="w-3 h-3 shrink-0 opacity-75"></i>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if($permit->status === 'pending')
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <form method="POST" action="{{ route('student-permits.approve', $permit->id) }}">
                                @csrf
                                <button type="submit" onclick="return confirm('Setujui izin {{ addslashes($permit->student?->full_name ?? 'siswa') }} dan isi absensi otomatis?')"
                                        class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i> Setujui
                                </button>
                            </form>
                            <button type="button"
                                    @click="rejectUrl = '{{ route('student-permits.reject', $permit->id) }}'; rejectStudent = @js($permit->student?->full_name ?? 'Siswa'); rejectModal = true;"
                                    class="w-full h-10 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-900/60 text-xs font-extrabold flex items-center justify-center gap-1.5">
                                <i data-lucide="x" class="w-4 h-4"></i> Tolak
                            </button>
                        </div>
                    @elseif($permit->teacher_note)
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 italic">Catatan: "{{ $permit->teacher_note }}"</p>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada pengajuan izin siswa.
                </div>
            @endforelse
        </div>

        @if($permits->hasPages())
            <div class="pt-2">{{ $permits->links() }}</div>
        @endif

        <!-- BOTTOM SHEET REJECT -->
        <div x-show="rejectModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="rejectModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tolak Izin: <span x-text="rejectStudent"></span></h3>
                <form method="POST" :action="rejectUrl" class="space-y-3">
                    @csrf
                    <textarea name="teacher_note" rows="3" required placeholder="Alasan penolakan wajib diisi..."
                              class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="rejectModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-rose-600 text-white text-xs font-extrabold">Tolak Izin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
