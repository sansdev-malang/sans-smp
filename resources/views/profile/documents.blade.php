@php
    $unitDipMap = [];
    foreach ($diplomaLevels as $k => $v) {
        if ($d = $diplomas->get($k)) {
            $unitDipMap[$k] = [
                'institution_name' => $d->institution_name ?? '',
                'graduation_year' => $d->graduation_year ?? '',
                'diploma_number' => $d->diploma_number ?? '',
            ];
        }
    }
    $unitOtherMap = [];
    foreach ($otherDocuments as $od) {
        $unitOtherMap[(string) $od->id] = [
            'id' => $od->id,
            'title' => $od->title ?? '',
            'notes' => $od->notes ?? '',
        ];
    }
@endphp

<x-admin-layout>
    <div x-data="{
            activeTab: '{{ $activeTab }}',
            showDiplomaModal: {{ ($errors->has('level') || ($activeTab === 'diploma' && $errors->has('file'))) ? 'true' : 'false' }},
            diplomaLevel: '{{ old('level', 'sd') }}',
            diplomaLabel: '{{ $diplomaLevels[old('level', 'sd')] ?? 'SD / MI' }}',
            diplomaInstitution: '{{ addslashes(old('institution_name', '')) }}',
            diplomaYear: '{{ addslashes(old('graduation_year', '')) }}',
            diplomaNumber: '{{ addslashes(old('diploma_number', '')) }}',
            openDiplomaModal(level, label) {
                const doc = (window.__unitDipMap || {})[level] || {};
                this.diplomaLevel = level;
                this.diplomaLabel = label;
                this.diplomaInstitution = doc.institution_name || '';
                this.diplomaYear = doc.graduation_year || '';
                this.diplomaNumber = doc.diploma_number || '';
                this.showDiplomaModal = true;
            },
            showOtherModal: {{ ($activeTab === 'other' && $errors->any()) ? 'true' : 'false' }},
            otherMode: 'create',
            otherId: null,
            otherTitle: '{{ addslashes(old('title', '')) }}',
            otherNotes: '{{ addslashes(old('notes', '')) }}',
            openOtherCreate() {
                this.otherMode = 'create';
                this.otherId = null;
                this.otherTitle = '';
                this.otherNotes = '';
                this.showOtherModal = true;
            },
            openOtherEdit(docId) {
                const doc = (window.__unitOtherMap || {})[String(docId)] || {};
                this.otherMode = 'edit';
                this.otherId = doc.id || docId;
                this.otherTitle = doc.title || '';
                this.otherNotes = doc.notes || '';
                this.showOtherModal = true;
            }
        }" class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">

        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Dokumen Pegawai</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Arsip pribadi <strong>{{ $employee->name }}</strong> &bull; Tersinkronisasi otomatis dengan HRD Pusat.
                </p>
            </div>
            <a href="{{ route('my-employee-profile.edit') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50">
                <i data-lucide="user" class="w-3.5 h-3.5"></i>
                Profil Pegawai
            </a>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-2 flex flex-wrap items-center justify-between gap-2 shadow-sm">
            <div class="flex flex-wrap gap-1.5">
                @foreach(['diploma' => 'Ijazah (PDF SD–S3)', 'sk' => 'SK Pegawai (PDF)', 'other' => 'Lainnya (PDF / Gambar)'] as $tKey => $tLabel)
                    <a href="{{ route('my-documents.index', ['tab' => $tKey]) }}"
                       class="px-4 py-2 rounded-lg text-xs font-semibold transition-all {{ $activeTab === $tKey ? 'bg-slate-900 dark:bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $tLabel }}
                    </a>
                @endforeach
            </div>
            @if($activeTab === 'other')
                <button type="button" @click="openOtherCreate()"
                        class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white text-xs font-semibold cursor-pointer">
                    + Upload Dokumen Lainnya
                </button>
            @endif
        </section>

        @if($activeTab === 'diploma')
            <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                @foreach($diplomaLevels as $levelKey => $levelLabel)
                    @php $doc = $diplomas->get($levelKey); @endphp
                    <div class="flex flex-col justify-between gap-3 p-4 rounded-xl border {{ $doc ? 'border-emerald-200 dark:border-emerald-900/50 bg-white dark:bg-slate-900' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }} shadow-xs">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 dark:text-slate-100">{{ $levelLabel }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $doc ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                                    {{ $doc ? 'PDF Ada' : 'Belum ada' }}
                                </span>
                            </div>
                            @if($doc)
                                <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" title="{{ $doc->original_filename }}">
                                    {{ $doc->original_filename ?: basename($doc->file_path) }}
                                    @if($doc->file_size) ({{ number_format(max(1, $doc->file_size / 1024), 0) }} KB) @endif
                                </p>
                                @if($doc->institution_name || $doc->graduation_year || $doc->diploma_number)
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                                        {{ collect([$doc->institution_name, $doc->graduation_year ? 'Lulus ' . $doc->graduation_year : null, $doc->diploma_number ? 'No: ' . $doc->diploma_number : null])->filter()->implode(' • ') }}
                                    </p>
                                @endif
                            @else
                                <p class="text-[11px] text-slate-400">Belum ada file PDF diunggah.</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                            @if($doc)
                                <a href="{{ route('my-documents.diplomas.download', ['level' => $levelKey, 'preview' => 1]) }}" target="_blank"
                                   class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold">Lihat</a>
                                <a href="{{ route('my-documents.diplomas.download', ['level' => $levelKey]) }}"
                                   class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold">Unduh</a>
                                <button type="button" @click="openDiplomaModal('{{ $levelKey }}', '{{ addslashes($levelLabel) }}')"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer">Ganti</button>
                                <form method="POST" action="{{ route('my-documents.diplomas.destroy', ['level' => $levelKey]) }}" onsubmit="return confirm('Hapus file ijazah {{ $levelLabel }} ini?')" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/30 text-rose-600 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                </form>
                            @else
                                <button type="button" @click="openDiplomaModal('{{ $levelKey }}', '{{ addslashes($levelLabel) }}')"
                                        class="px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white text-[11px] font-semibold cursor-pointer">+ Upload PDF</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>

        @elseif($activeTab === 'sk')
            @if($skDocuments->isEmpty())
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-10 text-center text-xs text-slate-400">
                    Belum ada dokumen SK pegawai dari HRD Pusat untuk unit ini.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    @foreach($skDocuments as $sk)
                        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-xs flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h4 class="font-bold text-slate-900 dark:text-slate-100 truncate">{{ $sk->title }}</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ collect([$sk->document_number ? 'No. SK: ' . $sk->document_number : null, $sk->document_date ? $sk->document_date->format('d M Y') : null, $sk->file_size ? $sk->formatted_size : null])->filter()->implode(' • ') }}
                                </p>
                                @if($sk->notes)<p class="text-[10px] text-slate-400 mt-0.5 truncate">{{ $sk->notes }}</p>@endif
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('my-documents.download', [$sk->id, 'preview' => 1]) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold">Lihat</a>
                                <a href="{{ route('my-documents.download', $sk->id) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold">Unduh</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        @else
            @if($otherDocuments->isEmpty())
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-10 text-center text-xs text-slate-400">
                    Belum ada dokumen lainnya. Klik <strong>+ Upload Dokumen Lainnya</strong> untuk mengunggah berkas PDF atau foto (dioptimasi otomatis agar hemat penyimpanan).
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    @foreach($otherDocuments as $doc)
                        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-xs flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="font-bold text-slate-900 dark:text-slate-100 truncate">{{ $doc->title }}</h4>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold uppercase text-slate-600 dark:text-slate-300">
                                        {{ $doc->isPdf() ? 'PDF' : 'Gambar' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">{{ $doc->notes ?: ($doc->original_filename ?: '') }}</p>
                                @if($doc->file_size)<p class="text-[10px] text-slate-400 mt-0.5">Ukuran: {{ $doc->formatted_size }}</p>@endif
                            </div>
                            <div class="flex items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <a href="{{ route('my-documents.download', [$doc->id, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold">Lihat</a>
                                <a href="{{ route('my-documents.download', $doc->id) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold">Unduh</a>
                                <button type="button" @click="openOtherEdit({{ $doc->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 text-[11px] font-semibold cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('my-documents.other.destroy', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        <template x-teleport="body">
            <div x-show="showDiplomaModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div @click="showDiplomaModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl text-left">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Upload Ijazah PDF (<span x-text="diplomaLabel"></span>)</h3>
                                <p class="text-[11px] text-slate-500">Hanya menerima format PDF (.pdf), maksimal 10 MB.</p>
                            </div>
                            <button type="button" @click="showDiplomaModal = false" class="p-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 cursor-pointer" aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('my-documents.diplomas.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
                            @csrf
                            <input type="hidden" name="level" :value="diplomaLevel">
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">File PDF Ijazah <span class="text-rose-500">*</span></label>
                                <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-slate-200 dark:border-slate-800 rounded-xl p-1.5 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Nama Sekolah / Universitas (Opsional)</label>
                                <input type="text" name="institution_name" x-model="diplomaInstitution" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold mb-1">Tahun Lulus (Opsional)</label>
                                    <input type="text" name="graduation_year" x-model="diplomaYear" placeholder="Contoh: 2020" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold mb-1">No. Ijazah (Opsional)</label>
                                    <input type="text" name="diploma_number" x-model="diplomaNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                                </div>
                            </div>
                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                                <button type="button" @click="showDiplomaModal = false" class="px-4 py-2 rounded-xl font-semibold text-slate-600 cursor-pointer">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-indigo-600 text-white font-bold cursor-pointer">Simpan Ijazah PDF</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>

        <template x-teleport="body">
            <div x-show="showOtherModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div @click="showOtherModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl text-left">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50" x-text="otherMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Upload Dokumen Lainnya'"></h3>
                            <button type="button" @click="showOtherModal = false" class="p-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 cursor-pointer" aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                        <form method="POST" :action="otherMode === 'edit' && otherId ? '/dokumen-pegawai/other/' + otherId : '{{ route('my-documents.other.store') }}'" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
                            @csrf
                            <template x-if="otherMode === 'edit'">
                                <input type="hidden" name="_method" value="PUT">
                            </template>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                <input type="text" name="title" x-model="otherTitle" required placeholder="Contoh: KTP / Kartu Keluarga / Sertifikat" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Keterangan (Opsional)</label>
                                <textarea name="notes" rows="2" x-model="otherNotes" placeholder="Contoh: Berlaku hingga 2028 / catatan tambahan" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900"></textarea>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">File PDF / Gambar (JPG, PNG, WebP - maks 10MB) <span x-show="otherMode !== 'edit'" class="text-rose-500">*</span></label>
                                <input type="file" name="file" accept="application/pdf,.pdf,image/*" :required="otherMode !== 'edit'"
                                       onchange="window.compressUnitFile(this, 'unitDocOptInfo')"
                                       class="w-full text-xs border border-slate-200 dark:border-slate-800 rounded-xl p-1.5 bg-white dark:bg-slate-900">
                                <p id="unitDocOptInfo" class="text-[10px] text-emerald-600 mt-1"></p>
                            </div>
                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                                <button type="button" @click="showOtherModal = false" class="px-4 py-2 rounded-xl font-semibold text-slate-600 cursor-pointer">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-indigo-600 text-white font-bold cursor-pointer">Simpan &amp; Sinkronkan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.__unitDipMap = @json($unitDipMap);
        window.__unitOtherMap = @json($unitOtherMap);
        window.compressUnitFile = async function(inputEl, infoId) {
            const file = inputEl.files && inputEl.files[0];
            if (!file) return;
            const info = document.getElementById(infoId);
            if (!file.type || !file.type.startsWith('image/') || file.type.includes('svg') || file.size < 250 * 1024) {
                if (info) info.textContent = `Ukuran file: ${Math.max(1, Math.round(file.size / 1024))} KB`;
                return;
            }
            try {
                const bitmap = await createImageBitmap(file);
                const maxDim = 1600;
                let w = bitmap.width, h = bitmap.height;
                if (w > maxDim || h > maxDim) {
                    const s = Math.min(maxDim / w, maxDim / h);
                    w = Math.max(1, Math.round(w * s));
                    h = Math.max(1, Math.round(h * s));
                }
                const c = document.createElement('canvas'); c.width = w; c.height = h;
                c.getContext('2d').drawImage(bitmap, 0, 0, w, h);
                const blob = await new Promise(r => c.toBlob(r, 'image/webp', 0.82)) || await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
                if (blob && blob.size < file.size) {
                    const f = new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: blob.type });
                    const dt = new DataTransfer(); dt.items.add(f); inputEl.files = dt.files;
                    if (info) info.textContent = `Diperkecil otomatis: ${Math.round(file.size / 1024)} KB -> ${Math.max(1, Math.round(f.size / 1024))} KB`;
                }
            } catch (e) {}
        };
    </script>
</x-admin-layout>
