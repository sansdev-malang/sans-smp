<x-mobile-layout :title="'Izin Siswa Digital'" :subtitle="$pendingCount . ' menunggu persetujuan'">
    <div class="p-4 pb-6 space-y-4"
         x-data="{
             classroomId: @js((string) ($selectedClassroomId ?? '')),
             statusFilter: @js($statusFilter),
             searchQuery: '',
             loadingList: false,
             fetchController: null,
             requestToken: 0,
             approveModal: false,
             approveUrl: '',
             approveStudent: '',
             approveSubmitting: false,
             rejectModal: false,
             rejectUrl: '',
             rejectStudent: '',
             rejectSubmitting: false,
             buildUrl(st = this.statusFilter) {
                 const url = new URL(@js(route('student-permits.index')), window.location.origin);
                 if (this.classroomId !== '') url.searchParams.set('classroom_id', this.classroomId);
                 if (st !== '') url.searchParams.set('status', st);
                 return url.toString();
             },
             async loadPermits(st = this.statusFilter) {
                 if (this.fetchController) this.fetchController.abort();
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;
                 this.statusFilter = st;
                 this.loadingList = true;

                 const fetchUrl = this.buildUrl(st);
                 window.history.replaceState({}, '', fetchUrl);

                 try {
                     const res = await fetch(fetchUrl, {
                         headers: { 'X-Requested-With': 'XMLHttpRequest' },
                         signal: this.fetchController.signal,
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     const nextEl = doc.getElementById('permit-list-region');
                     const curEl = document.getElementById('permit-list-region');
                     if (!nextEl || !curEl) { window.location.href = fetchUrl; return; }
                     curEl.innerHTML = nextEl.innerHTML;
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = fetchUrl;
                     return;
                 } finally {
                     if (myToken === this.requestToken) this.loadingList = false;
                 }
             },
             matchesStudent(name, typeName) {
                 const q = this.searchQuery.trim().toLowerCase();
                 if (!q) return true;
                 return String(name || '').toLowerCase().includes(q) || String(typeName || '').toLowerCase().includes(q);
             }
         }">

        <!-- HERO SUMMARY -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Portal Wali Murid</span>
                <p class="text-xl font-extrabold mt-0.5 truncate">{{ $pendingCount }} Menunggu</p>
                <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate">Permohonan izin &amp; sakit siswa</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0">
                <i data-lucide="file-check-2" class="w-5 h-5 text-white"></i>
            </div>
        </section>

        <!-- FILTERS -->
        <div class="space-y-2.5">
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
                @foreach(['all' => 'Semua', 'pending' => 'Menunggu (' . $pendingCount . ')', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $stKey => $stLabel)
                    <a :href="buildUrl('{{ $stKey }}')" data-no-loader
                       @click.prevent="loadPermits('{{ $stKey }}')"
                       :class="statusFilter === '{{ $stKey }}' ? 'bg-[#009846] text-white border-[#009846]' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800'"
                       class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap border transition-colors">
                        {{ $stLabel }}
                    </a>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <select name="classroom_id" x-model="classroomId" @change="loadPermits()"
                        class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white shadow-sm">
                    <option value="">Semua Rombel</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" x-model="searchQuery" placeholder="Cari nama siswa atau jenis izin..."
                           class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white shadow-sm">
                </div>
            </div>
        </div>

        <!-- SKELETON -->
        <div x-show="loadingList" x-cloak class="space-y-3">
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 animate-pulse">
                    <div class="flex items-center justify-between gap-2">
                        <div class="space-y-1.5 flex-1">
                            <div class="h-4 w-40 rounded bg-slate-200 dark:bg-zinc-800"></div>
                            <div class="h-3 w-24 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                        </div>
                        <div class="h-5 w-16 rounded-full bg-slate-100 dark:bg-zinc-800"></div>
                    </div>
                    <div class="h-14 rounded-2xl bg-slate-100 dark:bg-zinc-800/60"></div>
                </div>
            @endfor
        </div>

        <!-- PERMIT LIST -->
        <div id="permit-list-region" x-show="!loadingList" class="space-y-3">
            @forelse($permits as $permit)
                @php
                    $stBadge = match($permit->status) {
                        'pending' => ['bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300', 'Menunggu'],
                        'approved' => ['bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400', 'Disetujui'],
                        default => ['bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300', 'Ditolak'],
                    };
                    $studentName = $permit->student?->full_name ?? 'Siswa';
                    $studentPhoto = $permit->student?->student_photo_url ?? null;
                @endphp
                <div x-show="matchesStudent(@js($studentName), @js($permit->type ?? ''))"
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-sm">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($studentPhoto)
                                <img src="{{ $studentPhoto }}" alt="Foto {{ $studentName }}"
                                     data-photo-popup data-photo-name="{{ $studentName }}" data-photo-meta="{{ $permit->classroom?->name ?? '-' }}"
                                     class="w-10 h-10 rounded-2xl object-cover shrink-0 cursor-pointer">
                            @else
                                <div class="w-10 h-10 rounded-2xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($studentName, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $studentName }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                    {{ $permit->classroom?->name ?? '-' }} &bull;
                                    <strong class="uppercase">{{ $permit->type }}</strong>
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $stBadge[0] }}">
                            {{ $stBadge[1] }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 dark:text-zinc-300 bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800 space-y-2">
                        <div class="flex items-center gap-1.5 font-bold text-slate-800 dark:text-white">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#009846] shrink-0"></i>
                            <span>
                                {{ optional($permit->start_date)->translatedFormat('d M Y') }}
                                @if($permit->end_date && $permit->end_date != $permit->start_date)
                                    s/d {{ optional($permit->end_date)->translatedFormat('d M Y') }}
                                @endif
                            </span>
                        </div>
                        <p class="leading-relaxed">{{ $permit->reason }}</p>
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
                                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                        <img src="{{ $permitAttUrl }}" alt="Lampiran Izin {{ $studentName }}"
                                             data-photo-popup data-photo-name="Lampiran Izin: {{ $studentName }}" data-photo-meta="{{ $permit->type }}"
                                             loading="lazy" class="w-full max-h-44 object-cover cursor-pointer">
                                    </div>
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
                            <button type="button"
                                    @click="approveUrl = '{{ route('student-permits.approve', $permit->id) }}'; approveStudent = @js($studentName); approveSubmitting = false; approveModal = true;"
                                    class="w-full h-10 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-95 transition">
                                <i data-lucide="check" class="w-4 h-4"></i> Setujui
                            </button>
                            <button type="button"
                                    @click="rejectUrl = '{{ route('student-permits.reject', $permit->id) }}'; rejectStudent = @js($studentName); rejectSubmitting = false; rejectModal = true;"
                                    class="w-full h-10 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-900/60 text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-95 transition">
                                <i data-lucide="x" class="w-4 h-4"></i> Tolak
                            </button>
                        </div>
                    @elseif($permit->teacher_note)
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 italic bg-slate-50/70 dark:bg-zinc-950/50 px-3 py-2 rounded-xl">
                            Catatan: "{{ $permit->teacher_note }}"
                        </p>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold shadow-sm">
                    Belum ada pengajuan izin siswa.
                </div>
            @endforelse

            @if($permits->hasPages())
                <div class="flex items-center justify-between pt-2">
                    <a href="{{ $permits->previousPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $permits->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500">{{ $permits->currentPage() }} / {{ $permits->lastPage() }}</span>
                    <a href="{{ $permits->nextPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$permits->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        </div>

        <!-- BOTTOM SHEET APPROVE -->
        <div x-show="approveModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="if(!approveSubmitting) approveModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Setujui Izin: <span x-text="approveStudent"></span></h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Absensi kelas pada tanggal terkait akan otomatis terisi.</p>
                    </div>
                    <button type="button" @click="approveModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" :action="approveUrl" @submit="approveSubmitting = true" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Catatan Guru / Admin (Opsional)</label>
                        <textarea name="teacher_note" rows="2" placeholder="Disetujui oleh wali kelas..."
                                  class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="approveModal = false" :disabled="approveSubmitting" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="approveSubmitting" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 disabled:opacity-60">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="approveSubmitting" x-cloak></i>
                            <span x-text="approveSubmitting ? 'Memproses...' : 'Ya, Setujui'">Ya, Setujui</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET REJECT -->
        <div x-show="rejectModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="if(!rejectSubmitting) rejectModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tolak Izin: <span x-text="rejectStudent"></span></h3>
                    <button type="button" @click="rejectModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" :action="rejectUrl" @submit="rejectSubmitting = true" class="space-y-3">
                    @csrf
                    <textarea name="teacher_note" rows="3" required placeholder="Alasan penolakan wajib diisi..."
                              class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-white"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="rejectModal = false" :disabled="rejectSubmitting" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="rejectSubmitting" class="h-11 rounded-2xl bg-rose-600 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 disabled:opacity-60">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="rejectSubmitting" x-cloak></i>
                            <span x-text="rejectSubmitting ? 'Memproses...' : 'Tolak Izin'">Tolak Izin</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
