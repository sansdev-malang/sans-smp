<x-mobile-layout :title="'Arsip Siswa'" :subtitle="$students->count() . ' siswa (' . ($stats['percentage'] ?? 0) . '% lengkap)'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        uploadModal: false,
        studentId: '',
        studentName: '',
        docType: 'akta_kelahiran',
        fileName: '',
        fileSize: '',
        submitting: false,
        openUploadModal(id, name, type) {
            this.studentId = id;
            this.studentName = name;
            this.docType = type;
            this.fileName = '';
            this.fileSize = '';
            this.submitting = false;
            if (this.$refs.archiveFileInput) this.$refs.archiveFileInput.value = '';
            this.uploadModal = true;
        },
        formatBytes(bytes) {
            if (!bytes) return '';
            return bytes < 1048576 ? Math.max(1, Math.round(bytes / 1024)) + ' KB' : (bytes / 1048576).toFixed(2) + ' MB';
        }
    }">

        <!-- FILTER -->
        <form method="GET" action="{{ route('student-archives.index') }}" class="space-y-2.5">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama siswa / NIS..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="classroom_id" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="all" @selected($selectedClassroomId === 'all')>Semua Rombel</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <div data-ajax-sync="status-options">
                    <select name="status" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                        <option value="complete" @selected($statusFilter === 'complete')>Lengkap ({{ $stats['complete'] }})</option>
                        <option value="incomplete" @selected($statusFilter === 'incomplete')>Kurang ({{ $stats['incomplete'] }})</option>
                    </select>
                </div>
            </div>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-3">
            @forelse($students as $st)
                @php $cl = $st->document_checklist; @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIS {{ $st->nis ?? '-' }} &bull; {{ $st->classroom?->name ?? '-' }}</p>
                        </div>
                        <button type="button" @click="openUploadModal({{ $st->id }}, @js($st->full_name), 'akta_kelahiran')"
                                class="px-3 py-1.5 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0">
                            + Berkas
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                        @if($cl['akta'])
                            <a href="{{ $cl['akta']['url'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ Akta</a>
                        @else
                            <button type="button" @click="openUploadModal({{ $st->id }}, @js($st->full_name), 'akta_kelahiran')" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ Akta</button>
                        @endif
                        @if($cl['kk'])
                            <a href="{{ $cl['kk']['url'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ KK</a>
                        @else
                            <button type="button" @click="openUploadModal({{ $st->id }}, @js($st->full_name), 'kartu_keluarga')" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ KK</button>
                        @endif
                        @if($cl['foto'])
                            <a href="{{ $cl['foto'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ Foto</a>
                        @else
                            <button type="button" @click="openUploadModal({{ $st->id }}, @js($st->full_name), 'pas_foto')" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ Foto</button>
                        @endif
                    </div>

                    @if($st->uploadedDocuments && $st->uploadedDocuments->isNotEmpty())
                        <div class="space-y-1.5 pt-1 border-t border-slate-100 dark:border-zinc-800">
                            @foreach($st->uploadedDocuments as $doc)
                                <div class="flex items-center justify-between px-3 py-2 rounded-2xl bg-slate-50 dark:bg-zinc-950 text-xs">
                                    <span class="font-semibold truncate mr-2">{{ $doc->title ?: ($documentTypes[$doc->document_type] ?? $doc->document_type) }}</span>
                                    <a href="{{ route('student-archives.download', $doc->id) }}" class="text-[#009846] font-bold shrink-0">Unduh</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Tidak ada data arsip siswa.
                </div>
            @endforelse
        </div>

        <!-- UPLOAD SHEET -->
        <template x-teleport="body">
            <div x-show="uploadModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="uploadModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4 max-h-[90vh] overflow-y-auto shadow-2xl">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">Unggah Arsip Siswa</h3>
                            <p class="text-[11px] font-semibold text-[#009846] dark:text-emerald-400 truncate mt-0.5" x-text="studentName"></p>
                        </div>
                        <button type="button" @click="uploadModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('student-archives.store') }}" enctype="multipart/form-data"
                          @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                          data-loading-text="Mengunggah berkas arsip..." class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="student_id" :value="studentId">

                        <div>
                            <label for="archive-doc-type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Jenis Dokumen <span class="text-rose-500">*</span></label>
                            <select id="archive-doc-type" name="document_type" x-model="docType" required class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                                @foreach($documentTypes as $dtKey => $dtLabel)
                                    <option value="{{ $dtKey }}">{{ is_array($dtLabel) ? ($dtLabel['label'] ?? $dtKey) : $dtLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="archive-doc-title" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Judul Dokumen <span class="text-rose-500">*</span></label>
                            <input id="archive-doc-title" type="text" name="title" required placeholder="Misal: Akta Kelahiran Siswa"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-zinc-100 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Berkas Arsip <span class="text-rose-500">*</span></label>
                            <label for="archive-upload-file"
                                   :class="fileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="fileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="fileName || 'Ketuk untuk pilih berkas PDF / foto'"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="fileSize ? ('Ukuran: ' + fileSize + ' • Siap diunggah') : 'Format PDF, JPG, PNG, atau WebP'"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="fileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input x-ref="archiveFileInput" id="archive-upload-file" type="file" name="file" accept=".pdf,image/*" required
                                   @change="const f = $event.target.files?.[0]; fileName = f ? f.name : ''; fileSize = f ? formatBytes(f.size) : '';"
                                   class="sr-only">
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <button type="button" @click="uploadModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold text-slate-700 dark:text-zinc-200">Batal</button>
                            <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                    class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 transition">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Berkas'">Simpan Berkas</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
