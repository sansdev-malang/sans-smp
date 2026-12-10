@php
    $activeCat = strtolower((string) request('category', 'all'));
    $activeStatus = strtolower((string) request('status', 'all'));
    $searchQ = trim((string) request('search', ''));
    $catOptions = ['all' => 'Semua', 'umum' => 'Umum', 'akademik' => 'Akademik', 'kegiatan' => 'Kegiatan', 'keuangan' => 'Keuangan', 'penting' => 'Penting'];
@endphp

<x-mobile-layout title="Pengumuman Wali Murid" subtitle="Siaran Portal Wali SMP" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        showModal: false,
        editMode: false,
        submitting: false,
        loadingList: false,
        attName: '',
        attSize: '',
        formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        },
        category: '{{ $activeCat }}',
        status: '{{ $activeStatus }}',
        search: @js($searchQ),
        actionUrl: '{{ route('parent-announcements.store') }}',
        form: {
            title: '',
            category: 'umum',
            target_type: 'all',
            target_classroom_ids: [],
            content: '',
            publish_date_input: '',
            expiry_date_input: '',
            is_active: true,
            is_pinned: false
        },
        async loadList(cat = null, st = null) {
            if (cat !== null) this.category = cat;
            if (st !== null) this.status = st;
            const params = new URLSearchParams();
            if (this.category && this.category !== 'all') params.set('category', this.category);
            if (this.status && this.status !== 'all') params.set('status', this.status);
            if ((this.search || '').trim() !== '') params.set('search', this.search.trim());
            const url = '{{ route('parent-announcements.index') }}' + (params.toString() ? ('?' + params.toString()) : '');
            this.loadingList = true;
            try {
                const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.getElementById('mobile-parent-ann-list');
                const cur = document.getElementById('mobile-parent-ann-list');
                if (fresh && cur) cur.innerHTML = fresh.innerHTML;
                window.history.replaceState({}, '', url);
                window.lucide?.createIcons?.();
            } catch (e) {
                window.location.href = url;
            } finally {
                this.loadingList = false;
            }
        },
        openCreate() {
            this.editMode = false;
            this.submitting = false;
            this.attName = '';
            this.attSize = '';
            if (this.$refs.parentAnnFile) this.$refs.parentAnnFile.value = '';
            this.actionUrl = '{{ route('parent-announcements.store') }}';
            this.form = { title: '', category: 'umum', target_type: 'all', target_classroom_ids: [], content: '', publish_date_input: '', expiry_date_input: '', is_active: true, is_pinned: false };
            this.showModal = true;
        },
        openEdit(item) {
            this.editMode = true;
            this.submitting = false;
            this.attName = '';
            this.attSize = '';
            if (this.$refs.parentAnnFile) this.$refs.parentAnnFile.value = '';
            this.actionUrl = '{{ url('parent-announcements') }}/' + item.id;
            this.form = {
                title: item.title,
                category: item.category,
                target_type: item.target_type,
                target_classroom_ids: (item.target_classroom_ids || []).map(String),
                content: item.content,
                publish_date_input: item.publish_date_input || '',
                expiry_date_input: item.expiry_date_input || '',
                is_active: !!item.is_active,
                is_pinned: !!item.is_pinned
            };
            this.showModal = true;
        }
    }">

        {{-- Stats Row --}}
        <div class="grid grid-cols-4 gap-2 text-center">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-2.5 shadow-2xs">
                <p class="text-[10px] text-slate-400 font-semibold">Total</p>
                <p class="text-base font-extrabold text-slate-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-2.5 shadow-2xs">
                <p class="text-[10px] text-[#009846] dark:text-emerald-400 font-semibold">Aktif</p>
                <p class="text-base font-extrabold text-[#009846] dark:text-emerald-400">{{ $stats['active'] }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-2.5 shadow-2xs">
                <p class="text-[10px] text-sky-600 dark:text-sky-400 font-semibold">Rombel</p>
                <p class="text-base font-extrabold text-sky-600 dark:text-sky-400">{{ $stats['targeted'] }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-2.5 shadow-2xs">
                <p class="text-[10px] text-amber-600 dark:text-amber-400 font-semibold">Pin</p>
                <p class="text-base font-extrabold text-amber-600 dark:text-amber-400">{{ $stats['pinned'] }}</p>
            </div>
        </div>

        {{-- Search & Filter Card --}}
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-2xs space-y-3">
            <div class="flex items-center gap-2">
                <form @submit.prevent="loadList()" class="flex-1 flex items-center gap-2">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" x-model="search" placeholder="Cari judul atau isi..."
                               class="w-full h-10 pl-8 pr-8 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-xs text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 focus:outline-none focus:border-[#009846]">
                        <button type="button" x-show="(search || '').trim().length > 0" x-cloak @click="search = ''; loadList()"
                                class="w-6 h-6 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center absolute right-1.5 top-1/2 -translate-y-1/2" aria-label="Reset pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <button type="submit" class="h-10 px-3.5 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold shrink-0">Cari</button>
                </form>

                <button type="button" @click="openCreate()"
                        class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1 shadow-sm shrink-0 active:scale-95 transition-transform">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Buat</span>
                </button>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 no-scrollbar">
                @foreach($catOptions as $ck => $cl)
                    <button type="button" @click="loadList('{{ $ck }}', null)"
                            :class="category === '{{ $ck }}' ? 'bg-[#009846] text-white shadow-xs' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                            class="px-3 py-1.5 rounded-full text-[11px] font-extrabold whitespace-nowrap transition-colors">
                        {{ $cl }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-1.5">
                @foreach(['all' => 'Semua Status', 'active' => 'Aktif', 'inactive' => 'Nonaktif'] as $sk => $sl)
                    <button type="button" @click="loadList(null, '{{ $sk }}')"
                            :class="status === '{{ $sk }}' ? 'border-[#009846] bg-[#009846]/10 text-[#009846] dark:text-emerald-400' : 'border-slate-200 dark:border-zinc-800 text-slate-500 dark:text-zinc-400'"
                            class="px-2.5 py-1 rounded-xl border text-[10px] font-bold transition-colors">
                        {{ $sl }}
                    </button>
                @endforeach
            </div>
        </section>

        {{-- Skeleton --}}
        <div x-show="loadingList" x-cloak class="space-y-2.5">
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2 animate-pulse">
                    <div class="h-3 w-24 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-3/4 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
                    <div class="h-3 w-full rounded-full bg-slate-100 dark:bg-zinc-800/70"></div>
                </div>
            @endfor
        </div>

        {{-- Announcements List --}}
        <div id="mobile-parent-ann-list" x-show="!loadingList" class="space-y-3">
            <div class="space-y-2.5">
                @forelse($announcements as $item)
                    @php
                        $targetNames = [];
                        if ($item->target_type === 'classrooms' && is_array($item->target_classroom_ids)) {
                            foreach ($item->target_classroom_ids as $cid) {
                                if (isset($classroomMap[$cid])) $targetNames[] = $classroomMap[$cid];
                            }
                        }
                        $payload = [
                            'id' => $item->id,
                            'title' => $item->title,
                            'category' => $item->category,
                            'target_type' => $item->target_type,
                            'target_classroom_ids' => $item->target_classroom_ids ?? [],
                            'content' => $item->content,
                            'publish_date_input' => $item->publish_date ? $item->publish_date->format('Y-m-d\TH:i') : '',
                            'expiry_date_input' => $item->expiry_date ? $item->expiry_date->format('Y-m-d') : '',
                            'is_active' => $item->is_active,
                            'is_pinned' => $item->is_pinned,
                        ];
                        $catPill = match (strtolower((string) $item->category)) {
                            'penting' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                            'akademik' => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                            'keuangan' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                            'kegiatan' => 'bg-violet-100 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
                            default => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
                        };
                    @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if($item->is_pinned)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold uppercase">Pin</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $catPill }}">{{ $item->category }}</span>
                                </div>
                                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1.5 leading-snug">{{ $item->title }}</h4>
                            </div>
                            <form action="{{ route('parent-announcements.toggle', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer {{ $item->is_active ? 'bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </div>

                        <p class="text-[11px] text-slate-600 dark:text-zinc-400 line-clamp-2 leading-relaxed">{{ strip_tags($item->content) }}</p>

                        <div class="flex flex-wrap items-center gap-1 text-[10px]">
                            @if($item->target_type === 'classrooms' && !empty($targetNames))
                                @foreach($targetNames as $cName)
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-300 font-semibold">{{ $cName }}</span>
                                @endforeach
                            @else
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-300 font-semibold">Seluruh Wali Murid</span>
                            @endif
                        </div>

                        @if($item->attachment)
                            <a href="{{ route('parent-announcements.download', $item->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#009846] dark:text-emerald-400">
                                <i data-lucide="paperclip" class="w-3 h-3"></i>
                                <span class="truncate">{{ basename($item->attachment) }}</span>
                            </a>
                        @endif

                        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-zinc-800 text-[11px]">
                            <span class="text-slate-400 dark:text-zinc-500">{{ ($item->publish_date ?? $item->created_at)->translatedFormat('d M Y, H:i') }}</span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="openEdit(@js($payload))"
                                        class="px-2.5 py-1 rounded-xl border border-slate-200 dark:border-zinc-700 text-slate-700 dark:text-zinc-200 font-bold cursor-pointer">
                                    Edit
                                </button>
                                <form action="{{ route('parent-announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman wali murid ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 font-bold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 rounded-3xl border border-slate-200/80 dark:border-zinc-800 p-8 text-center text-xs text-slate-400">
                        Belum ada pengumuman wali murid.
                    </div>
                @endforelse
            </div>

            @if($announcements->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $announcements->previousPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $announcements->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">{{ $announcements->currentPage() }} / {{ $announcements->lastPage() }}</span>
                    <a href="{{ $announcements->nextPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$announcements->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        </div>

        {{-- Bottom Sheet Modal Create/Edit --}}
        <template x-teleport="body">
            <div x-show="showModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative bg-white dark:bg-zinc-900 w-full max-w-xl rounded-t-3xl max-h-[88vh] overflow-y-auto p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-3.5 shadow-2xl">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Pengumuman Wali' : 'Buat Pengumuman Wali'"></h3>
                        <button type="button" @click="showModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 dark:text-zinc-300" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <form :action="actionUrl" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-3 text-xs">
                        @csrf
                        <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Judul *</label>
                            <input type="text" name="title" x-model="form.title" required class="w-full h-11 px-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100 font-bold">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Kategori</label>
                                <select name="category" x-model="form.category" class="w-full h-11 px-3 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100 font-bold">
                                    <option value="umum">Umum</option>
                                    <option value="akademik">Akademik</option>
                                    <option value="kegiatan">Kegiatan</option>
                                    <option value="keuangan">Keuangan</option>
                                    <option value="penting">Penting</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Target</label>
                                <select name="target_type" x-model="form.target_type" class="w-full h-11 px-3 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100 font-bold">
                                    <option value="all">Semua Wali</option>
                                    <option value="classrooms">Rombel Tertentu</option>
                                </select>
                            </div>
                        </div>

                        <div x-show="form.target_type === 'classrooms'" class="border border-slate-200 dark:border-zinc-800 rounded-2xl p-3 max-h-36 overflow-y-auto grid grid-cols-2 gap-2 bg-slate-50/50 dark:bg-zinc-950">
                            @foreach($classrooms as $cr)
                                <label class="flex items-center gap-1.5 text-[11px] text-slate-700 dark:text-slate-200">
                                    <input type="checkbox" name="target_classroom_ids[]" value="{{ $cr->id }}" x-model="form.target_classroom_ids" class="rounded text-[#009846]">
                                    <span class="truncate">{{ $cr->name }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Isi Pengumuman *</label>
                            <textarea name="content" rows="4" x-model="form.content" required class="w-full p-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Tanggal Tayang</label>
                                <input type="datetime-local" name="publish_date" x-model="form.publish_date_input" class="w-full h-10 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Berakhir</label>
                                <input type="date" name="expiry_date" x-model="form.expiry_date_input" class="w-full h-10 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1.5">Lampiran (PDF/Gambar)</label>
                            <label for="parentAnnAttInput"
                                   :class="attName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="attName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <i data-lucide="paperclip" class="w-5 h-5"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="attName || 'Ketuk untuk lampirkan berkas / foto'"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="attSize ? ('Ukuran: ' + attSize + ' • Siap diunggah') : 'PDF, JPG, PNG, atau WEBP (Opsional)'"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="attName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="parentAnnAttInput" x-ref="parentAnnFile" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                   @change="const f = $event.target.files?.[0]; attName = f ? f.name : ''; attSize = f ? formatBytes(f.size) : '';"
                                   class="sr-only">
                        </div>

                        <div class="flex items-center gap-4 pt-1">
                            <label class="flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-[#009846]">
                                <span>Aktif Tayang</span>
                            </label>
                            <label class="flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300">
                                <input type="checkbox" name="is_pinned" value="1" x-model="form.is_pinned" class="rounded text-[#009846]">
                                <span>Sematkan (Pin)</span>
                            </label>
                        </div>

                        <button type="submit" :disabled="submitting"
                                class="w-full h-11 rounded-2xl bg-[#009846] text-white font-extrabold shadow-sm cursor-pointer disabled:opacity-60 flex items-center justify-center gap-2">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengumuman'">Simpan Pengumuman</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
