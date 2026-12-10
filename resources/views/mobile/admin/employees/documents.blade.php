@php
    $unitAdmEmpMap = [];
    $unitAdmDocMap = [];
    foreach ($employees as $e) {
        $unitAdmEmpMap[(string) $e->id] = ['id' => $e->id, 'name' => $e->name];
        foreach ($e->employeeDocuments->where('category', 'other') as $od) {
            $unitAdmDocMap[(string) $od->id] = [
                'id' => $od->id,
                'title' => $od->title ?? '',
                'notes' => $od->notes ?? '',
                'original_filename' => $od->original_filename ?? '',
            ];
        }
    }
@endphp

<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="['diploma' => 'Ijazah PDF', 'sk' => 'SK Pegawai (HRD)', 'other' => 'Dokumen Lainnya'][$activeTab]" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5"
         x-data="{
            activeTab: '{{ $activeTab }}',
            searchQuery: @js((string) request('search', '')),
            switchTab(tab) {
                if (this.activeTab === tab) return;
                this.activeTab = tab;
                const labels = { diploma: 'Ijazah PDF', sk: 'SK Pegawai (HRD)', other: 'Dokumen Lainnya' };
                const subEl = document.getElementById('mobile-header-subtitle');
                if (subEl && labels[tab]) subEl.textContent = labels[tab];
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            },
            matchesEmp(haystack) {
                const q = (this.searchQuery || '').trim().toLowerCase();
                return !q || (haystack || '').includes(q);
            },
            showSheet: false,
            modalMode: 'create',
            targetDocId: null,
            targetEmpId: '',
            targetEmpName: '',
            formCategory: '{{ $activeTab }}',
            formLevel: 's1',
            formLevelLabel: 'S1 / D4',
            levelLocked: false,
            formTitle: '',
            formGradYear: '',
            formDocNumber: '',
            formNotes: '',
            existingFileName: '',
            selectedFileName: '',
            selectedFileSize: '',
            fileError: '',
            submitting: false,
            openCreate(empId, level = null, label = null) {
                const emp = (window.__uMobAdmEmpMap || {})[String(empId)] || {};
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = this.activeTab === 'other' ? 'other' : 'diploma';
                this.targetEmpId = emp.id || empId;
                this.targetEmpName = emp.name || '';
                this.levelLocked = !!level;
                this.formLevel = level || 's1';
                this.formLevelLabel = label || 'S1 / D4';
                this.formTitle = '';
                this.formGradYear = '';
                this.formDocNumber = '';
                this.formNotes = '';
                this.existingFileName = '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.fileError = '';
                this.submitting = false;
                if (this.$refs.admDocFile) this.$refs.admDocFile.value = '';
                const info = document.getElementById('uMobAdmOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            },
            openEdit(empId, docId) {
                const emp = (window.__uMobAdmEmpMap || {})[String(empId)] || {};
                const doc = (window.__uMobAdmDocMap || {})[String(docId)] || {};
                this.modalMode = 'edit';
                this.targetDocId = doc.id || docId;
                this.formCategory = 'other';
                this.targetEmpId = emp.id || empId;
                this.targetEmpName = emp.name || '';
                this.levelLocked = false;
                this.formTitle = doc.title || '';
                this.formNotes = doc.notes || '';
                this.existingFileName = doc.original_filename || '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.fileError = '';
                this.submitting = false;
                if (this.$refs.admDocFile) this.$refs.admDocFile.value = '';
                const info = document.getElementById('uMobAdmOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            },
            async onFilePicked(e) {
                const el = e.target;
                const f = el.files?.[0];
                this.fileError = '';
                if (!f) {
                    this.selectedFileName = '';
                    this.selectedFileSize = '';
                    return;
                }
                await window.compressUnitMobAdmFile(el, 'uMobAdmOptInfo');
                const finalFile = el.files?.[0] || f;
                if (finalFile.size > 10 * 1024 * 1024) {
                    this.fileError = 'Ukuran file melebihi batas maksimal 10 MB.';
                    el.value = '';
                    this.selectedFileName = '';
                    this.selectedFileSize = '';
                    return;
                }
                this.selectedFileName = finalFile.name;
                this.selectedFileSize = finalFile.size < 1024 ? (finalFile.size + ' B') : (finalFile.size < 1024 * 1024 ? Math.max(1, Math.round(finalFile.size / 1024)) + ' KB' : (finalFile.size / (1024 * 1024)).toFixed(2) + ' MB');
            },
            submitForm(e) {
                if (this.submitting) return;
                if (this.modalMode !== 'edit' && !this.$refs.admDocFile?.files?.length) {
                    this.fileError = 'Silakan pilih file dokumen terlebih dahulu.';
                    return;
                }
                this.submitting = true;
                window.showMobileSavingOverlay?.('Menyimpan & menyinkronkan dokumen...');
                e.target.submit();
            }
         }">

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- TABS -->
        <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold">
            <button type="button" @click="switchTab('diploma')"
                    :class="activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">Ijazah</button>
            <button type="button" @click="switchTab('sk')"
                    :class="activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">SK HRD</button>
            <button type="button" @click="switchTab('other')"
                    :class="activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                    class="h-9 rounded-xl flex items-center justify-center transition-all">Lainnya</button>
        </div>

        <!-- SEARCH -->
        <form method="GET" action="{{ route('employees.documents.index') }}" data-no-loader
              @submit.prevent="try { const u = new URL(window.location.href); if (searchQuery.trim()) u.searchParams.set('search', searchQuery.trim()); else u.searchParams.delete('search'); window.history.replaceState({}, '', u.toString()); } catch (e) {}"
              class="flex items-center gap-2">
            <input type="hidden" name="tab" :value="activeTab">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" name="search" x-model="searchQuery" placeholder="Cari nama / NIY / jabatan..."
                       class="w-full h-11 pl-10 pr-8 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-zinc-100 focus:outline-none focus:border-[#009846]">
                <button type="button" x-show="searchQuery.trim().length > 0" x-cloak @click="searchQuery = ''"
                        class="w-6 h-6 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center absolute right-2 top-1/2 -translate-y-1/2" aria-label="Reset pencarian">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0 active:scale-95 transition-transform">Cari</button>
        </form>

        <!-- LIST PEGAWAI & DOKUMEN -->
        <div class="space-y-2.5">
            @forelse($employees as $emp)
                @php
                    $empPhotoUrl = $emp->photo_url;
                    $empPos = $emp->position ?: ($emp->employeeType?->name ?? '-');
                    $empInitials = collect(preg_split('/\s+/', trim((string) $emp->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'PG';
                    $empHaystack = strtolower(trim($emp->name . ' ' . ($emp->niy ?? '') . ' ' . $empPos));
                    $dMap = $emp->diplomas->keyBy('level');
                    $skDocs = $emp->employeeDocuments->where('category', 'sk');
                    $otherDocs = $emp->employeeDocuments->where('category', 'other');
                @endphp
                <div x-show="matchesEmp(@js($empHaystack))"
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 text-xs shadow-2xs">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-[#009846]/10 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center overflow-hidden shrink-0 border border-slate-200/70 dark:border-zinc-800">
                                @if($empPhotoUrl)
                                    <img src="{{ $empPhotoUrl }}" alt="{{ $emp->name }}"
                                         data-photo-popup data-photo-name="{{ $emp->name }}" data-photo-meta="{{ ($emp->niy ? 'NIY ' . $emp->niy . ' • ' : '') . $empPos }}"
                                         onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');"
                                         class="w-full h-full object-cover cursor-pointer">
                                    <span class="hidden">{{ $empInitials }}</span>
                                @else
                                    {{ $empInitials }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $emp->name }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                    {{ $emp->niy ? 'NIY: ' . $emp->niy . ' • ' : '' }}{{ $empPos }}
                                </p>
                            </div>
                        </div>
                        <button type="button" x-show="activeTab !== 'sk'" x-cloak @click="openCreate({{ $emp->id }})"
                                class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0 active:scale-95 transition-transform">+ Upload</button>
                    </div>

                    <!-- TAB: IJAZAH -->
                    <div x-show="activeTab === 'diploma'" @if($activeTab !== 'diploma') style="display: none;" @endif class="flex flex-wrap gap-1.5">
                        @foreach($levels as $code => $label)
                            @php $doc = $dMap->get($code); @endphp
                            @if($doc)
                                <a href="{{ route('employees.documents.download', ['diploma', $doc->id, 'preview' => 1]) }}" target="_blank"
                                   class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-900 text-[#009846] dark:text-emerald-400 font-extrabold">{{ strtoupper($code) }}</a>
                            @else
                                <button type="button" @click="openCreate({{ $emp->id }}, '{{ $code }}', '{{ addslashes($label) }}')"
                                        class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 font-semibold">+ {{ strtoupper($code) }}</button>
                            @endif
                        @endforeach
                    </div>

                    <!-- TAB: SK HRD -->
                    <div x-show="activeTab === 'sk'" @if($activeTab !== 'sk') style="display: none;" @endif class="space-y-2">
                        @forelse($skDocs as $doc)
                            <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-white truncate">{{ $doc->title }}</div>
                                    <div class="text-[10px] text-slate-400 truncate">{{ $doc->document_number ? 'No. SK: ' . $doc->document_number . ' • ' : '' }}{{ $doc->formatted_size }}</div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('employees.documents.download', ['sk', $doc->id, 'preview' => 1]) }}" target="_blank"
                                       class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold text-[10px]">Lihat</a>
                                    <a href="{{ route('employees.documents.download', ['sk', $doc->id]) }}"
                                       class="px-2.5 py-1 rounded-xl bg-[#009846] text-white font-bold text-[10px]">Unduh</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 dark:text-zinc-500 italic">Belum ada SK dari HRD.</p>
                        @endforelse
                    </div>

                    <!-- TAB: LAINNYA -->
                    <div x-show="activeTab === 'other'" @if($activeTab !== 'other') style="display: none;" @endif class="space-y-2">
                        @forelse($otherDocs as $doc)
                            <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-white truncate">{{ $doc->title }}</div>
                                    <div class="text-[10px] text-slate-400 truncate">{{ $doc->formatted_size }} &bull; {{ $doc->notes ?: $doc->original_filename }}</div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('employees.documents.download', ['other', $doc->id, 'preview' => 1]) }}" target="_blank"
                                       class="px-2 py-1 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold text-[10px]">Lihat</a>
                                    <button type="button" @click="openEdit({{ $emp->id }}, {{ $doc->id }})"
                                            class="px-2 py-1 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold text-[10px]">Edit</button>
                                    <form method="POST" action="{{ route('employees.documents.destroy', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="category" value="other">
                                        <button type="submit" class="px-2 py-1 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 font-bold text-[10px]">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 dark:text-zinc-500 italic">Belum ada dokumen lainnya.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-xs text-slate-400">Tidak ada data pegawai.</div>
            @endforelse
        </div>

        <!-- BOTTOM SHEET UPLOAD / EDIT -->
        <template x-teleport="body">
            <div x-show="showSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 space-y-4 text-xs shadow-2xl">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="formCategory === 'diploma' ? ('Unggah Ijazah PDF' + (levelLocked ? ' (' + formLevelLabel + ')' : '')) : (modalMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya')"></h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5" x-text="targetEmpName"></p>
                        </div>
                        <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="modalMode === 'edit' && targetDocId ? '/employees/documents/' + targetDocId : '{{ route('employees.documents.store') }}'" enctype="multipart/form-data" @submit.prevent="submitForm($event)" class="space-y-3.5">
                        @csrf
                        <template x-if="modalMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                        <input type="hidden" name="employee_id" :value="targetEmpId">
                        <input type="hidden" name="category" :value="formCategory">

                        <template x-if="formCategory === 'diploma'">
                            <div class="space-y-3">
                                <template x-if="levelLocked"><input type="hidden" name="level" :value="formLevel"></template>
                                <template x-if="!levelLocked">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Jenjang Ijazah</label>
                                        <select name="level" x-model="formLevel" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold text-slate-800 dark:text-zinc-100">
                                            @foreach($levels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                        </select>
                                    </div>
                                </template>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Nama Sekolah / Universitas (Opsional)</label>
                                    <input type="text" name="institution_name" x-model="formTitle" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Tahun Lulus (Opsional)</label>
                                        <input type="text" name="graduation_year" x-model="formGradYear" inputmode="numeric" placeholder="Contoh: 2020" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">No. Ijazah (Opsional)</label>
                                        <input type="text" name="diploma_number" x-model="formDocNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100">
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="formCategory !== 'diploma'">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                    <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KTP / Kartu Keluarga / Sertifikat" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold text-slate-800 dark:text-zinc-100">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1">Keterangan (Opsional)</label>
                                    <input type="text" name="notes" x-model="formNotes" placeholder="Contoh: Catatan atau keterangan tambahan" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-zinc-100">
                                </div>
                            </div>
                        </template>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-400 mb-1.5">
                                File Dokumen <span x-show="modalMode !== 'edit'" class="text-rose-500">*</span>
                            </label>
                            <label for="uMobAdmDocFile"
                                   :class="fileError ? 'border-rose-400 bg-rose-50/60 dark:bg-rose-950/30' : (selectedFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60')"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="selectedFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg x-show="!selectedFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                    <svg x-show="selectedFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="selectedFileName || (modalMode === 'edit' && existingFileName ? ('File saat ini: ' + existingFileName) : 'Ketuk untuk pilih file')"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="selectedFileName ? ('Siap diunggah • ' + selectedFileSize) : (formCategory === 'other' ? 'Format PDF, JPG, PNG, WEBP • Maks. 10 MB' : 'Hanya PDF (.pdf) • Maks. 10 MB')"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="selectedFileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="uMobAdmDocFile" x-ref="admDocFile" type="file" name="file"
                                   :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                   @change="onFilePicked($event)" class="sr-only">
                            <p id="uMobAdmOptInfo" class="text-[11px] font-semibold text-[#009846] mt-1"></p>
                            <p x-show="fileError" x-text="fileError" class="text-[11px] font-semibold text-rose-600 mt-1"></p>
                        </div>

                        <button type="submit" :disabled="submitting"
                                :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                class="w-full h-11 rounded-2xl bg-[#009846] text-white font-extrabold flex items-center justify-center gap-2 transition">
                            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Menyimpan &amp; Sinkronkan...' : 'Simpan &amp; Sinkronkan'">Simpan &amp; Sinkronkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>
    <script>
        window.__uMobAdmEmpMap = @json($unitAdmEmpMap);
        window.__uMobAdmDocMap = @json($unitAdmDocMap);
        window.compressUnitMobAdmFile = async function(inputEl, infoId) {
            const f = inputEl.files && inputEl.files[0];
            if (!f) return;
            const info = document.getElementById(infoId);
            if (!f.type || !f.type.startsWith('image/') || f.type.includes('svg') || f.size < 250 * 1024) {
                if (info) info.textContent = '';
                return;
            }
            if (info) info.textContent = 'Mengoptimasi gambar...';
            try {
                const bm = await createImageBitmap(f);
                let w = bm.width, h = bm.height;
                const max = 1600;
                if (w > max || h > max) {
                    const r = Math.min(max / w, max / h);
                    w = Math.max(1, Math.round(w * r));
                    h = Math.max(1, Math.round(h * r));
                }
                const c = document.createElement('canvas');
                c.width = w;
                c.height = h;
                c.getContext('2d').drawImage(bm, 0, 0, w, h);
                if (bm.close) bm.close();
                const blob = await new Promise((res) => c.toBlob(res, 'image/webp', 0.82))
                    || await new Promise((res) => c.toBlob(res, 'image/jpeg', 0.84));
                if (blob && blob.size < f.size) {
                    const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
                    const out = new File([blob], f.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type });
                    const dt = new DataTransfer();
                    dt.items.add(out);
                    inputEl.files = dt.files;
                    if (info) info.textContent = `Dioptimasi otomatis: ${Math.round(f.size / 1024)} KB -> ${Math.max(1, Math.round(out.size / 1024))} KB`;
                } else if (info) {
                    info.textContent = '';
                }
            } catch (e) {
                if (info) info.textContent = '';
            }
        };
    </script>
</x-mobile-layout>
