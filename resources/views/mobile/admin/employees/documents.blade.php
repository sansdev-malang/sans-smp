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
            ];
        }
    }
@endphp

<x-mobile-layout :title="'Kelola Dokumen Pegawai'" :subtitle="['diploma' => 'Ijazah PDF', 'sk' => 'SK Pegawai (HRD)', 'other' => 'Lainnya'][$activeTab]" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5"
         x-data="{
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
            openCreate(empId, level = null, label = null) {
                const emp = (window.__uMobAdmEmpMap || {})[String(empId)] || {};
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = '{{ $activeTab }}';
                this.targetEmpId = emp.id || empId;
                this.targetEmpName = emp.name || '';
                this.levelLocked = !!level;
                this.formLevel = level || 's1';
                this.formLevelLabel = label || 'S1 / D4';
                this.formTitle = '';
                this.formGradYear = '';
                this.formDocNumber = '';
                this.formNotes = '';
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
                this.showSheet = true;
            }
         }">

        <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold">
            <a href="{{ route('employees.documents.index', array_filter(['tab' => 'diploma', 'search' => request('search')])) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600' }}">Ijazah</a>
            <a href="{{ route('employees.documents.index', array_filter(['tab' => 'sk', 'search' => request('search')])) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600' }}">SK HRD</a>
            <a href="{{ route('employees.documents.index', array_filter(['tab' => 'other', 'search' => request('search')])) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600' }}">Lainnya</a>
        </div>

        <form method="GET" action="{{ route('employees.documents.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIY / jabatan..." class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0">Cari</button>
        </form>

        <div class="space-y-2.5">
            @forelse($employees as $emp)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 space-y-3 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $emp->name }}</h3>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ $emp->niy ? 'NIY: ' . $emp->niy . ' • ' : '' }}{{ $emp->position ?: ($emp->employeeType?->name ?? '-') }}
                            </p>
                        </div>
                        @if($activeTab !== 'sk')
                            <button type="button" @click="openCreate({{ $emp->id }})" class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0">+ Upload</button>
                        @endif
                    </div>

                    @if($activeTab === 'diploma')
                        @php $dMap = $emp->diplomas->keyBy('level'); @endphp
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($levels as $code => $label)
                                @php $doc = $dMap->get($code); @endphp
                                @if($doc)
                                    <a href="{{ route('employees.documents.download', ['diploma', $doc->id, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1 rounded-xl bg-emerald-50 text-[#009846] font-extrabold">{{ strtoupper($code) }}</a>
                                @else
                                    <button type="button" @click="openCreate({{ $emp->id }}, '{{ $code }}', '{{ addslashes($label) }}')" class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-500 font-semibold">+ {{ strtoupper($code) }}</button>
                                @endif
                            @endforeach
                        </div>
                    @else
                        @php $docs = $emp->employeeDocuments->where('category', $activeTab); @endphp
                        @forelse($docs as $doc)
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold truncate">{{ $doc->title }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $doc->document_number ? 'No. SK: ' . $doc->document_number . ' • ' : '' }}{{ $doc->formatted_size }}</div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('employees.documents.download', [$activeTab, $doc->id, 'preview' => 1]) }}" target="_blank" class="px-2 py-1 rounded-lg border font-bold text-[10px]">Lihat</a>
                                    @if($activeTab === 'other')
                                        <button type="button" @click="openEdit({{ $emp->id }}, {{ $doc->id }})" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700 font-bold text-[10px]">Edit</button>
                                        <form method="POST" action="{{ route('employees.documents.destroy', $doc->id) }}" onsubmit="return confirm('Hapus?')">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="category" value="other">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600 font-bold text-[10px]">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 italic">Belum ada dokumen.</p>
                        @endforelse
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-2xl p-8 text-center text-xs text-slate-400">Tidak ada data pegawai.</div>
            @endforelse
        </div>

        <template x-teleport="body">
            <div x-show="showSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[80] flex items-end justify-center">
                <div @click="showSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold" x-text="formCategory === 'diploma' ? ('Unggah Ijazah PDF' + (levelLocked ? ' (' + formLevelLabel + ')' : '')) : (modalMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya')"></h3>
                            <p class="text-[11px] text-slate-500" x-text="targetEmpName"></p>
                        </div>
                        <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="modalMode === 'edit' && targetDocId ? '/employees/documents/' + targetDocId : '{{ route('employees.documents.store') }}'" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <template x-if="modalMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                        <input type="hidden" name="employee_id" :value="targetEmpId">
                        <input type="hidden" name="category" :value="formCategory">
                        @if($activeTab === 'diploma')
                            <template x-if="levelLocked"><input type="hidden" name="level" :value="formLevel"></template>
                            <template x-if="!levelLocked">
                                <select name="level" x-model="formLevel" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border font-bold">
                                    @foreach($levels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                </select>
                            </template>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Sekolah / Universitas (Opsional)</label>
                                <input type="text" name="institution_name" x-model="formTitle" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Lulus (Opsional)</label>
                                    <input type="text" name="graduation_year" x-model="formGradYear" placeholder="Contoh: 2020" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Ijazah (Opsional)</label>
                                    <input type="text" name="diploma_number" x-model="formDocNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border">
                                </div>
                            </div>
                        @else
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KTP / Kartu Keluarga / Sertifikat" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keterangan (Opsional)</label>
                                <input type="text" name="notes" x-model="formNotes" placeholder="Contoh: Catatan atau keterangan tambahan" class="w-full h-11 px-3 rounded-2xl bg-slate-50 border">
                            </div>
                        @endif
                        <div>
                            <input type="file" name="file" :required="modalMode !== 'edit'"
                                   :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                   onchange="window.compressUnitMobAdmFile(this, 'uMobAdmOptInfo')"
                                   class="w-full text-xs">
                            <p class="text-[10px] text-slate-400 mt-1" x-text="formCategory === 'other' ? 'Gambar bebas ukuran (otomatis dioptimasi). PDF maks 10MB.' : 'Hanya file PDF (maks 10MB).'"></p>
                            <p id="uMobAdmOptInfo" class="text-[11px] text-[#009846] mt-0.5"></p>
                        </div>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white font-extrabold">Simpan &amp; Sinkronkan</button>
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
                if (info) info.textContent = `Ukuran file: ${Math.max(1, Math.round(f.size / 1024))} KB`;
                return;
            }
            const form = inputEl.closest('form');
            const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
            if (submitBtn) submitBtn.disabled = true;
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
                    if (info) info.textContent = `✓ Dioptimasi otomatis: ${Math.round(f.size / 1024)} KB → ${Math.max(1, Math.round(out.size / 1024))} KB`;
                } else if (info) {
                    info.textContent = `Ukuran file: ${Math.max(1, Math.round(f.size / 1024))} KB`;
                }
            } catch (e) {
                if (info) info.textContent = `Ukuran file: ${Math.max(1, Math.round(f.size / 1024))} KB`;
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        };
    </script>
</x-mobile-layout>
