@php
    $unitDipMap = [];
    foreach ($diplomaLevels as $k => $v) {
        if ($d = $diplomas->get($k)) {
            $unitDipMap[$k] = [
                'institution_name' => $d->institution_name ?? '',
                'graduation_year' => $d->graduation_year ?? '',
                'diploma_number' => $d->diploma_number ?? '',
                'original_filename' => $d->original_filename ?? '',
            ];
        }
    }
    $unitOtherMap = [];
    foreach ($otherDocuments as $od) {
        $unitOtherMap[(string) $od->id] = [
            'id' => $od->id,
            'title' => $od->title ?? '',
            'notes' => $od->notes ?? '',
            'original_filename' => $od->original_filename ?? '',
        ];
    }
@endphp

<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="$employee->raw_name ?? $employee->name" :backUrl="route('mobile.profile')">
    <div class="p-4 space-y-4"
         x-data="{
            activeTab: '{{ $activeTab }}',
            switchTab(tab) {
                if (this.activeTab === tab) return;
                this.activeTab = tab;
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            },
            formatBytes(bytes) {
                if (!bytes) return '';
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            },
            showDiplomaModal: false,
            diplomaLevel: 's1',
            diplomaLabel: 'S1 / D4',
            diplomaInstitution: '',
            diplomaYear: '',
            diplomaNumber: '',
            diplomaExistingFile: '',
            diplomaFileName: '',
            diplomaFileSize: '',
            diplomaFileError: '',
            diplomaSubmitting: false,
            openDiploma(level, label) {
                const doc = (window.__unitMobDipMap || {})[level] || {};
                this.diplomaLevel = level;
                this.diplomaLabel = label;
                this.diplomaInstitution = doc.institution_name || '';
                this.diplomaYear = doc.graduation_year || '';
                this.diplomaNumber = doc.diploma_number || '';
                this.diplomaExistingFile = doc.original_filename || '';
                this.diplomaFileName = '';
                this.diplomaFileSize = '';
                this.diplomaFileError = '';
                this.diplomaSubmitting = false;
                if (this.$refs.diplomaFileInput) this.$refs.diplomaFileInput.value = '';
                this.showDiplomaModal = true;
            },
            onDiplomaFileChange(e) {
                const f = e.target.files?.[0];
                this.diplomaFileError = '';
                if (!f) {
                    this.diplomaFileName = '';
                    this.diplomaFileSize = '';
                    return;
                }
                if (f.size > 10 * 1024 * 1024) {
                    this.diplomaFileError = 'Ukuran file melebihi batas maksimal 10 MB.';
                    e.target.value = '';
                    this.diplomaFileName = '';
                    this.diplomaFileSize = '';
                    return;
                }
                this.diplomaFileName = f.name;
                this.diplomaFileSize = this.formatBytes(f.size);
            },
            submitDiploma(e) {
                if (this.diplomaSubmitting) return;
                if (!this.$refs.diplomaFileInput?.files?.length) {
                    this.diplomaFileError = 'Silakan pilih file PDF ijazah terlebih dahulu.';
                    return;
                }
                this.diplomaSubmitting = true;
                window.showMobileSavingOverlay?.('Mengunggah & menyinkronkan ijazah...');
                e.target.submit();
            },

            showOtherModal: false,
            otherMode: 'create',
            otherId: null,
            otherTitle: '',
            otherNotes: '',
            otherExistingFile: '',
            otherFileName: '',
            otherFileSize: '',
            otherCompressNote: '',
            otherFileError: '',
            otherSubmitting: false,
            openOtherCreate() {
                this.otherMode = 'create';
                this.otherId = null;
                this.otherTitle = '';
                this.otherNotes = '';
                this.otherExistingFile = '';
                this.otherFileName = '';
                this.otherFileSize = '';
                this.otherCompressNote = '';
                this.otherFileError = '';
                this.otherSubmitting = false;
                if (this.$refs.otherFileInput) this.$refs.otherFileInput.value = '';
                this.showOtherModal = true;
            },
            openOtherEdit(docId) {
                const doc = (window.__unitMobOtherMap || {})[String(docId)] || {};
                this.otherMode = 'edit';
                this.otherId = doc.id || docId;
                this.otherTitle = doc.title || '';
                this.otherNotes = doc.notes || '';
                this.otherExistingFile = doc.original_filename || '';
                this.otherFileName = '';
                this.otherFileSize = '';
                this.otherCompressNote = '';
                this.otherFileError = '';
                this.otherSubmitting = false;
                if (this.$refs.otherFileInput) this.$refs.otherFileInput.value = '';
                this.showOtherModal = true;
            },
            async onOtherFileChange(e) {
                const inputEl = e.target;
                const origFile = inputEl.files?.[0];
                this.otherFileError = '';
                this.otherCompressNote = '';
                if (!origFile) {
                    this.otherFileName = '';
                    this.otherFileSize = '';
                    return;
                }
                const note = await window.compressUnitMobFile(inputEl);
                const finalFile = inputEl.files?.[0] || origFile;
                if (finalFile.size > 10 * 1024 * 1024) {
                    this.otherFileError = 'Ukuran file melebihi batas maksimal 10 MB.';
                    inputEl.value = '';
                    this.otherFileName = '';
                    this.otherFileSize = '';
                    return;
                }
                this.otherFileName = finalFile.name;
                this.otherFileSize = this.formatBytes(finalFile.size);
                this.otherCompressNote = note || '';
            },
            submitOther(e) {
                if (this.otherSubmitting) return;
                if (this.otherMode !== 'edit' && !this.$refs.otherFileInput?.files?.length) {
                    this.otherFileError = 'Silakan pilih file dokumen terlebih dahulu.';
                    return;
                }
                this.otherSubmitting = true;
                window.showMobileSavingOverlay?.('Menyimpan & menyinkronkan dokumen...');
                e.target.submit();
            }
         }">

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                <div class="font-bold">Gagal mengunggah dokumen:</div>
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold">
            <button type="button" @click="switchTab('diploma')"
                    :class="activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">Ijazah</button>
            <button type="button" @click="switchTab('sk')"
                    :class="activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">SK Unit</button>
            <button type="button" @click="switchTab('other')"
                    :class="activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">Lainnya</button>
        </div>

        <div x-show="activeTab === 'diploma'" @if($activeTab !== 'diploma') style="display: none;" @endif class="space-y-2.5">
            @foreach($diplomaLevels as $lvlCode => $lvlName)
                @php $dip = $diplomas->get($lvlCode); @endphp
                <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-extrabold text-slate-900 dark:text-white">{{ $lvlName }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $dip ? ($dip->institution_name ?: 'PDF Tersimpan') . ($dip->graduation_year ? ' (' . $dip->graduation_year . ')' : '') : 'Belum diunggah' }}</p>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        @if($dip)
                            <a href="{{ route('my-documents.diplomas.download', ['level' => $lvlCode, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold">Lihat</a>
                            <button type="button" @click="openDiploma('{{ $lvlCode }}', '{{ addslashes($lvlName) }}')" class="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold">Ganti</button>
                            <form method="POST" action="{{ route('my-documents.diplomas.destroy', ['level' => $lvlCode]) }}" onsubmit="return confirm('Hapus ijazah {{ $lvlName }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 font-bold">Hapus</button>
                            </form>
                        @else
                            <button type="button" @click="openDiploma('{{ $lvlCode }}', '{{ addslashes($lvlName) }}')" class="px-3 py-1.5 rounded-xl bg-[#009846] text-white font-bold active:scale-95 transition">Upload</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div x-show="activeTab === 'sk'" @if($activeTab !== 'sk') style="display: none;" @endif class="space-y-2.5">
            @forelse($skDocuments as $sk)
                <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-extrabold text-slate-900 dark:text-white truncate">{{ $sk->title }}</p>
                        <p class="text-[10px] text-slate-400">{{ $sk->document_number ? 'No. SK: ' . $sk->document_number : $sk->formatted_size }}</p>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('my-documents.download', [$sk->id, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold">Lihat</a>
                        <a href="{{ route('my-documents.download', $sk->id) }}" class="px-3 py-1.5 rounded-xl bg-[#009846] text-white font-bold">Unduh</a>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada SK dari HRD.</div>
            @endforelse
        </div>

        <div x-show="activeTab === 'other'" @if($activeTab !== 'other') style="display: none;" @endif class="space-y-3">
            <button type="button" @click="openOtherCreate()" class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-2xs active:scale-[0.99] transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                <span>Upload Dokumen Lainnya</span>
            </button>
            <div class="space-y-2.5">
                @forelse($otherDocuments as $doc)
                    <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 dark:text-white truncate">{{ $doc->title }}</p>
                            <p class="text-[10px] text-slate-400 truncate">{{ $doc->formatted_size }} &bull; {{ $doc->notes ?: $doc->original_filename }}</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <a href="{{ route('my-documents.download', [$doc->id, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold">Lihat</a>
                            <button type="button" @click="openOtherEdit({{ $doc->id }})" class="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold">Edit</button>
                            <form method="POST" action="{{ route('my-documents.other.destroy', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 font-bold">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada dokumen lainnya.</div>
                @endforelse
            </div>
        </div>

        <!-- DIPLOMA SHEET -->
        <template x-teleport="body">
            <div x-show="showDiplomaModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showDiplomaModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4 text-xs">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Unggah Ijazah <span class="text-[#009846]" x-text="diplomaLabel"></span></h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">File otomatis tersinkron ke data HRD.</p>
                        </div>
                        <button type="button" @click="showDiplomaModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('my-documents.diplomas.store') }}" enctype="multipart/form-data" @submit.prevent="submitDiploma($event)" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="level" :value="diplomaLevel">

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">File Ijazah (PDF) <span class="text-rose-500">*</span></label>
                            <label for="unit-mob-diploma-file"
                                   :class="diplomaFileError ? 'border-rose-400 bg-rose-50/60 dark:bg-rose-950/30' : (diplomaFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60')"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                                      :class="diplomaFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg x-show="!diplomaFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                    <svg x-show="diplomaFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="diplomaFileName || (diplomaExistingFile ? 'Pilih PDF baru untuk mengganti' : 'Ketuk untuk pilih file PDF')"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="diplomaFileName ? ('Siap diunggah • ' + diplomaFileSize) : 'Format .PDF • Maksimal 10 MB'"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="diplomaFileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="unit-mob-diploma-file" x-ref="diplomaFileInput" type="file" name="file" accept="application/pdf,.pdf" @change="onDiplomaFileChange($event)" class="sr-only">
                            <p x-show="diplomaFileError" x-text="diplomaFileError" class="text-[11px] font-semibold text-rose-600 mt-1.5"></p>
                        </div>

                        <div>
                            <label for="dip-inst" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Sekolah / Universitas <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <input id="dip-inst" type="text" name="institution_name" x-model="diplomaInstitution" placeholder="Contoh: Universitas Negeri Malang"
                                   class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                        </div>

                        <div>
                            <label for="dip-year" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Tahun Lulus <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <input id="dip-year" type="text" inputmode="numeric" name="graduation_year" x-model="diplomaYear" placeholder="Contoh: 2020"
                                   class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                        </div>

                        <div>
                            <label for="dip-number" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nomor Ijazah <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <input id="dip-number" type="text" name="diploma_number" x-model="diplomaNumber" placeholder="Contoh: DN-05 Ma 0123456"
                                   class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                        </div>

                        <button type="submit" :disabled="diplomaSubmitting"
                                :class="diplomaSubmitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-2">
                            <svg x-show="diplomaSubmitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-text="diplomaSubmitting ? 'Menyimpan &amp; Sinkronkan...' : 'Simpan &amp; Sinkronkan'">Simpan &amp; Sinkronkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>

        <!-- OTHER DOCUMENT CREATE / EDIT SHEET -->
        <template x-teleport="body">
            <div x-show="showOtherModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showOtherModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4 text-xs">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="otherMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya'"></h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">File otomatis tersinkron ke data HRD.</p>
                        </div>
                        <button type="button" @click="showOtherModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" :action="otherMode === 'edit' && otherId ? '/dokumen-pegawai/other/' + otherId : '{{ route('my-documents.other.store') }}'" enctype="multipart/form-data" @submit.prevent="submitOther($event)" class="space-y-3.5">
                        @csrf
                        <template x-if="otherMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div>
                            <label for="other-title" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Judul Dokumen <span class="text-rose-500">*</span></label>
                            <input id="other-title" type="text" name="title" x-model="otherTitle" required placeholder="Contoh: KTP / KK / Sertifikat Pendidik"
                                   class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                        </div>

                        <div>
                            <label for="other-notes" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Keterangan <span class="font-normal lowercase text-slate-400">(opsional)</span></label>
                            <input id="other-notes" type="text" name="notes" x-model="otherNotes" placeholder="Contoh: Nomor sertifikat atau catatan"
                                   class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">
                                File Dokumen <span x-show="otherMode !== 'edit'" class="text-rose-500">*</span>
                                <span x-show="otherMode === 'edit'" class="font-normal lowercase text-slate-400">(opsional jika tidak mengganti file)</span>
                            </label>
                            <label for="unit-mob-other-file"
                                   :class="otherFileError ? 'border-rose-400 bg-rose-50/60 dark:bg-rose-950/30' : (otherFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60')"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                                      :class="otherFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg x-show="!otherFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                    <svg x-show="otherFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="otherFileName || (otherMode === 'edit' && otherExistingFile ? ('File saat ini: ' + otherExistingFile) : 'Ketuk untuk pilih PDF atau gambar')"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="otherFileName ? ('Siap diunggah • ' + otherFileSize) : 'Format PDF, JPG, PNG, WEBP • Maks. 10 MB'"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="otherFileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="unit-mob-other-file" x-ref="otherFileInput" type="file" name="file" accept="application/pdf,.pdf,image/*" @change="onOtherFileChange($event)" class="sr-only">
                            <p x-show="otherCompressNote" x-text="otherCompressNote" class="text-[11px] font-semibold text-[#009846] mt-1.5"></p>
                            <p x-show="otherFileError" x-text="otherFileError" class="text-[11px] font-semibold text-rose-600 mt-1.5"></p>
                        </div>

                        <button type="submit" :disabled="otherSubmitting"
                                :class="otherSubmitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-2">
                            <svg x-show="otherSubmitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-text="otherSubmitting ? 'Menyimpan &amp; Sinkronkan...' : 'Simpan &amp; Sinkronkan'">Simpan &amp; Sinkronkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.__unitMobDipMap = @json($unitDipMap);
        window.__unitMobOtherMap = @json($unitOtherMap);
        window.compressUnitMobFile = async function(inputEl) {
            const file = inputEl.files && inputEl.files[0];
            if (!file) return '';
            if (!file.type || !file.type.startsWith('image/') || file.type.includes('svg') || file.size < 250 * 1024) return '';
            try {
                const bitmap = await createImageBitmap(file);
                let w = bitmap.width, h = bitmap.height;
                if (w > 1600 || h > 1600) { const s = Math.min(1600 / w, 1600 / h); w = Math.round(w * s); h = Math.round(h * s); }
                const c = document.createElement('canvas'); c.width = w; c.height = h; c.getContext('2d').drawImage(bitmap, 0, 0, w, h);
                const blob = await new Promise(r => c.toBlob(r, 'image/webp', 0.82)) || await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
                if (blob && blob.size < file.size) {
                    const f = new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: blob.type });
                    const dt = new DataTransfer(); dt.items.add(f); inputEl.files = dt.files;
                    return `Gambar dioptimalkan: ${Math.round(file.size / 1024)} KB -> ${Math.max(1, Math.round(f.size / 1024))} KB`;
                }
            } catch (e) {}
            return '';
        };
    </script>
</x-mobile-layout>
