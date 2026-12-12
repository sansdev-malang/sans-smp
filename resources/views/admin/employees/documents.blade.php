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

<x-admin-layout>
    <style>
        .doc-sticky-tabs {
            position: sticky;
            top: var(--doc-sticky-top, 53px);
            z-index: 20;
            box-shadow: 0 -12px 0 0 #f8fafc, 0 6px 14px -6px rgba(15, 23, 42, 0.12);
        }
        .dark .doc-sticky-tabs {
            box-shadow: 0 -12px 0 0 #09090b, 0 6px 16px -6px rgba(0, 0, 0, 0.55);
        }
        .doc-table-scroll {
            overflow: auto;
            max-height: var(--doc-table-max-h, calc(100vh - 235px));
            min-height: 280px;
            scrollbar-gutter: stable;
        }
        .doc-sticky-thead th {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: #f8fafc;
            box-shadow: inset 0 -1px 0 0 #e2e8f0;
        }
        .dark .doc-sticky-thead th {
            background-color: #0b1120;
            box-shadow: inset 0 -1px 0 0 #1e293b;
        }
    </style>

    <div id="doc-page-root" class="p-3.5 sm:p-5 lg:p-6 space-y-4 sm:space-y-5 text-left"
         x-data="{
            activeTab: '{{ $activeTab }}',
            showModal: false,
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
            openUpload(category, empId, presetLevel = null, presetLabel = null) {
                const emp = (window.__uAdmEmpMap || {})[String(empId)] || {};
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = category;
                this.targetEmpId = emp.id || empId;
                this.targetEmpName = emp.name || '';
                this.levelLocked = !!presetLevel;
                this.formLevel = presetLevel || 's1';
                this.formLevelLabel = presetLabel || 'S1 / D4';
                this.formTitle = '';
                this.formGradYear = '';
                this.formDocNumber = '';
                this.formNotes = '';
                this.showModal = true;
            },
            openEdit(empId, docId) {
                const emp = (window.__uAdmEmpMap || {})[String(empId)] || {};
                const doc = (window.__uAdmDocMap || {})[String(docId)] || {};
                this.modalMode = 'edit';
                this.targetDocId = doc.id || docId;
                this.formCategory = 'other';
                this.targetEmpId = emp.id || empId;
                this.targetEmpName = emp.name || '';
                this.levelLocked = false;
                this.formTitle = doc.title || '';
                this.formNotes = doc.notes || '';
                this.showModal = true;
            }
         }">

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Dokumen Pegawai Unit</h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Kelola Ijazah (PDF SD–S3) &amp; Dokumen Lainnya pegawai unit (tersinkron ke HRD Pusat), serta lihat SK dari HRD.</p>
            </div>
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali ke Data Pegawai
            </a>
        </section>

        <section class="doc-sticky-tabs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                @foreach(['diploma' => 'Ijazah (PDF SD–S3)', 'sk' => 'SK Pegawai (Dari HRD)', 'other' => 'Lainnya (PDF / Gambar)'] as $tKey => $tLabel)
                    <a href="{{ route('employees.documents.index', array_filter(['tab' => $tKey, 'search' => request('search')])) }}"
                       class="px-4 py-2 rounded-lg text-xs font-semibold transition-all {{ $activeTab === $tKey ? 'bg-slate-900 dark:bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                        {{ $tLabel }}
                    </a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('employees.documents.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1 max-w-xl">
                    <div class="relative flex-1 min-w-0">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai, NIY, atau jabatan..."
                               class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold rounded-lg hover:opacity-90 cursor-pointer">Cari</button>
                        @if(request('search'))
                            <a href="{{ route('employees.documents.index', ['tab' => $activeTab]) }}" class="h-9 px-3 inline-flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg">Reset</a>
                        @endif
                    </div>
                </div>
                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 shrink-0">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ $employees->count() }}</strong> pegawai
                </span>
            </form>
        </section>

        @if($activeTab === 'diploma')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                <div class="doc-table-scroll">
                    <table class="w-full text-xs text-left">
                        <thead class="doc-sticky-thead bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Pegawai</th>
                                @foreach($levels as $code => $label)<th class="px-2 py-3 text-center">{{ strtoupper($code) }}</th>@endforeach
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @forelse($employees as $emp)
                                @php $dMap = $emp->diplomas->keyBy('level'); @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $emp->name }}</div>
                                        <div class="text-[10px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-1.5">
                                            @if($emp->niy)
                                                <span class="font-mono text-slate-600 dark:text-slate-300">NIY: {{ $emp->niy }}</span>
                                                <span>&bull;</span>
                                            @endif
                                            <span>{{ $emp->position ?: ($emp->employeeType?->name ?? '-') }}</span>
                                        </div>
                                    </td>
                                    @foreach($levels as $code => $label)
                                        @php $doc = $dMap->get($code); @endphp
                                        <td class="px-2 py-3 text-center">
                                            @if($doc)
                                                <div class="inline-flex items-center gap-1">
                                                    <a href="{{ route('employees.documents.download', ['diploma', $doc->id, 'preview' => 1]) }}" target="_blank" title="Lihat {{ $doc->original_filename ?? $label }}" aria-label="Lihat {{ $doc->original_filename ?? $label }}" class="inline-flex items-center justify-center p-1 rounded bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-900 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors"><i data-lucide="eye" class="w-3 h-3"></i></a>
                                                    <a href="{{ route('employees.documents.download', ['diploma', $doc->id]) }}" class="p-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"><i data-lucide="download" class="w-3 h-3"></i></a>
                                                    <form method="POST" action="{{ route('employees.documents.destroy', $doc->id) }}" onsubmit="return confirm('Hapus ijazah {{ strtoupper($code) }}?')" class="inline">
                                                        @csrf @method('DELETE')
                                                        <input type="hidden" name="category" value="diploma">
                                                        <input type="hidden" name="filter_search" value="{{ request('search') }}">
                                                        <button type="submit" class="p-1 rounded bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                                    </form>
                                                </div>
                                            @else
                                                <button type="button" @click="openUpload('diploma', {{ $emp->id }}, '{{ $code }}', '{{ addslashes($label) }}')"
                                                        class="px-2 py-1 rounded border border-dashed border-slate-300 text-[10px] text-slate-400 hover:text-indigo-600 cursor-pointer">+</button>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" @click="openUpload('diploma', {{ $emp->id }})" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold cursor-pointer">+ Upload Ijazah</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-6 py-10 text-center text-slate-400">Tidak ada data pegawai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="space-y-3">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                    <div class="doc-table-scroll">
                        <table class="w-full text-xs text-left">
                            <thead class="doc-sticky-thead bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 w-64">Pegawai</th>
                                    <th class="px-4 py-3">Daftar {{ $activeTab === 'sk' ? 'SK Pegawai (Dari HRD)' : 'Dokumen Lainnya' }}</th>
                                    @if($activeTab === 'other')<th class="px-4 py-3 text-right w-40">Aksi</th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                @forelse($employees as $emp)
                                    @php $docs = $emp->employeeDocuments->where('category', $activeTab); @endphp
                                    <tr class="align-top">
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $emp->name }}</div>
                                            <div class="text-[10px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-1.5">
                                                @if($emp->niy)
                                                    <span class="font-mono text-slate-600 dark:text-slate-300">NIY: {{ $emp->niy }}</span>
                                                    <span>&bull;</span>
                                                @endif
                                                <span>{{ $emp->position ?: ($emp->employeeType?->name ?? '-') }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            @forelse($docs as $doc)
                                                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 mb-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $doc->title }}</div>
                                                        <div class="text-[10px] text-slate-500">
                                                            @if($doc->document_number) <span class="font-semibold">No. SK: {{ $doc->document_number }}</span> &bull; @endif
                                                            {{ $doc->formatted_size }} &bull; {{ $doc->notes ?: $doc->original_filename }}
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center gap-1.5">
                                                        <a href="{{ route('employees.documents.download', [$activeTab, $doc->id, 'preview' => 1]) }}" target="_blank" class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">Lihat</a>
                                                        <a href="{{ route('employees.documents.download', [$activeTab, $doc->id]) }}" class="px-2 py-1 rounded bg-slate-200 text-slate-700 text-[10px] font-semibold">Unduh</a>
                                                        @if($activeTab === 'other')
                                                            <button type="button" @click="openEdit({{ $emp->id }}, {{ $doc->id }})" class="px-2 py-1 rounded bg-amber-50 text-amber-700 text-[10px] font-semibold cursor-pointer">Edit</button>
                                                            <form method="POST" action="{{ route('employees.documents.destroy', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')" class="inline">
                                                                @csrf @method('DELETE')
                                                                <input type="hidden" name="category" value="other">
                                                                <input type="hidden" name="filter_search" value="{{ request('search') }}">
                                                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 text-[10px] font-semibold cursor-pointer">Hapus</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <span class="text-slate-400 italic text-[11px]">Belum ada dokumen.</span>
                                            @endforelse
                                        </td>
                                        @if($activeTab === 'other')
                                            <td class="px-4 py-3.5 text-right">
                                                <button type="button" @click="openUpload('other', {{ $emp->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold cursor-pointer">+ Upload</button>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">Tidak ada data pegawai.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        <template x-teleport="body">
            <div x-show="showModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 overflow-y-auto">
                <div @click="showModal = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl p-6 text-left">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="formCategory === 'diploma' ? ('Unggah Ijazah PDF' + (levelLocked ? ' (' + formLevelLabel + ')' : '')) : (modalMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya')"></h3>
                                <p class="text-[11px] text-slate-500" x-text="targetEmpName"></p>
                            </div>
                            <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 cursor-pointer" aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                        <form method="POST" :action="modalMode === 'edit' && targetDocId ? '/employees/documents/' + targetDocId : '{{ route('employees.documents.store') }}'" enctype="multipart/form-data" class="space-y-3 text-xs">
                            @csrf
                            <template x-if="modalMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                            <input type="hidden" name="employee_id" :value="targetEmpId">
                            <input type="hidden" name="category" :value="formCategory">
                            <input type="hidden" name="filter_search" value="{{ request('search') }}">

                            <template x-if="formCategory === 'diploma'">
                                <div class="space-y-3">
                                    <template x-if="levelLocked"><input type="hidden" name="level" :value="formLevel"></template>
                                    <template x-if="!levelLocked">
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenjang Pendidikan *</label>
                                            <select name="level" x-model="formLevel" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                                @foreach($levels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                            </select>
                                        </div>
                                    </template>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Sekolah / Universitas (Opsional)</label>
                                        <input type="text" name="institution_name" x-model="formTitle" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Lulus (Opsional)</label>
                                            <input type="text" name="graduation_year" x-model="formGradYear" placeholder="Contoh: 2020" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Ijazah (Opsional)</label>
                                            <input type="text" name="diploma_number" x-model="formDocNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="formCategory === 'other'">
                                <div class="space-y-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                        <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KTP / KK / Sertifikat Pendidik" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keterangan (Opsional)</label>
                                        <textarea name="notes" rows="2" x-model="formNotes" placeholder="Contoh: Catatan atau keterangan tambahan" class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg"></textarea>
                                    </div>
                                </div>
                            </template>

                            <input type="file" name="file" :required="modalMode !== 'edit'"
                                   :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                   onchange="window.compressUnitAdmFile(this, 'uAdmOptInfo')"
                                   class="w-full text-xs p-2 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            <p id="uAdmOptInfo" class="text-[10px] text-emerald-600 dark:text-emerald-400"></p>
                            <div class="pt-2 flex justify-end gap-2">
                                <button type="button" @click="showModal = false" class="h-9 px-4 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-lg font-semibold cursor-pointer">Batal</button>
                                <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-emerald-600 text-white rounded-lg font-semibold cursor-pointer">Simpan &amp; Sinkronkan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
    <script>
        window.__uAdmEmpMap = @json($unitAdmEmpMap);
        window.__uAdmDocMap = @json($unitAdmDocMap);
        window.compressUnitAdmFile = async function(el, infoId) {
            const f = el.files && el.files[0]; if (!f) return;
            const info = document.getElementById(infoId);
            if (!f.type || !f.type.startsWith('image/') || f.type.includes('svg') || f.size < 250 * 1024) return;
            try {
                const bm = await createImageBitmap(f);
                let w = bm.width, h = bm.height;
                if (w > 1600 || h > 1600) { const s = Math.min(1600 / w, 1600 / h); w = Math.round(w * s); h = Math.round(h * s); }
                const c = document.createElement('canvas'); c.width = w; c.height = h; c.getContext('2d').drawImage(bm, 0, 0, w, h);
                const b = await new Promise(r => c.toBlob(r, 'image/webp', 0.82)) || await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
                if (b && b.size < f.size) {
                    const nf = new File([b], f.name.replace(/\.[^.]+$/, '') + '.webp', { type: b.type });
                    const dt = new DataTransfer(); dt.items.add(nf); el.files = dt.files;
                    if (info) info.textContent = `Diperkecil: ${Math.round(f.size / 1024)} KB -> ${Math.max(1, Math.round(nf.size / 1024))} KB`;
                }
            } catch (e) {}
        };
        (function initDocStickyLayout() {
            const syncDocStickyMetrics = () => {
                const root = document.getElementById('doc-page-root');
                if (!root) return;
                const header = document.getElementById('header');
                const stickyTop = header ? Math.ceil(header.getBoundingClientRect().height) : 53;
                root.style.setProperty('--doc-sticky-top', stickyTop + 'px');

                const tabsBar = root.querySelector('.doc-sticky-tabs');
                const tabsHeight = tabsBar ? Math.ceil(tabsBar.getBoundingClientRect().height) : 132;
                const gap = window.innerWidth >= 1024 ? 44 : 36;
                const maxH = Math.max(280, window.innerHeight - stickyTop - tabsHeight - gap);
                root.style.setProperty('--doc-table-max-h', maxH + 'px');
            };
            syncDocStickyMetrics();
            window.addEventListener('resize', syncDocStickyMetrics);
        })();
    </script>
</x-admin-layout>
