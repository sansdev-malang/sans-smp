<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="$employee->name" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4"
         x-data="{
            showDiplomaModal: false,
            diplomaLevel: 's1',
            diplomaInstitution: '',
            diplomaYear: '',
            diplomaNumber: '',
            openDiploma(level, doc = null) {
                this.diplomaLevel = level;
                this.diplomaInstitution = doc ? (doc.institution_name || '') : '';
                this.diplomaYear = doc ? (doc.graduation_year || '') : '';
                this.diplomaNumber = doc ? (doc.diploma_number || '') : '';
                this.showDiplomaModal = true;
            },
            showOtherModal: false,
            otherMode: 'create',
            otherId: null,
            otherTitle: '',
            otherNotes: '',
            openOtherCreate() {
                this.otherMode = 'create';
                this.otherId = null;
                this.otherTitle = '';
                this.otherNotes = '';
                this.showOtherModal = true;
            },
            openOtherEdit(doc) {
                this.otherMode = 'edit';
                this.otherId = doc.id;
                this.otherTitle = doc.title || '';
                this.otherNotes = doc.notes || '';
                this.showOtherModal = true;
            }
         }">

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 text-xs space-y-1">
                @foreach($errors->all() as $err)<div>• {{ $err }}</div>@endforeach
            </div>
        @endif

        <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold">
            <a href="{{ route('my-documents.index', ['tab' => 'diploma']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">Ijazah</a>
            <a href="{{ route('my-documents.index', ['tab' => 'sk']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">SK Unit</a>
            <a href="{{ route('my-documents.index', ['tab' => 'other']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">Lainnya</a>
        </div>

        @if($activeTab === 'diploma')
            <div class="space-y-2.5">
                @foreach($diplomaLevels as $lvlCode => $lvlName)
                    @php $dip = $diplomas->get($lvlCode); @endphp
                    <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 dark:text-white">{{ $lvlName }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $dip ? ($dip->institution_name ?? 'Terunggah') . ($dip->graduation_year ? ' (' . $dip->graduation_year . ')' : '') : 'Belum diunggah' }}</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            @if($dip)
                                <a href="{{ route('my-documents.diplomas.download', ['level' => $lvlCode, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold">Lihat</a>
                                <button type="button" @click='openDiploma("{{ $lvlCode }}", @js($dip->only(["institution_name", "graduation_year", "diploma_number"])))' class="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 font-bold">Ganti</button>
                                <form method="POST" action="{{ route('my-documents.diplomas.destroy', ['level' => $lvlCode]) }}" onsubmit="return confirm('Hapus ijazah {{ $lvlName }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 font-bold">Hapus</button>
                                </form>
                            @else
                                <button type="button" @click='openDiploma("{{ $lvlCode }}")' class="px-2.5 py-1.5 rounded-xl bg-[#009846] text-white font-bold">Upload</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif($activeTab === 'sk')
            <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-[11px]">
                SK Pegawai hanya dapat diunggah melalui Admin HRD Pusat.
            </div>
            <div class="space-y-2.5">
                @forelse($skDocuments as $sk)
                    <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 dark:text-white truncate">{{ $sk->title }}</p>
                            <p class="text-[10px] text-slate-400">{{ $sk->document_number ?: $sk->formatted_size }}</p>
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
        @else
            <button type="button" @click="openOtherCreate()" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">+ Upload Dokumen Lainnya</button>
            <div class="space-y-2.5">
                @forelse($otherDocuments as $doc)
                    <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 dark:text-white truncate">{{ $doc->title }}</p>
                            <p class="text-[10px] text-slate-400">{{ $doc->formatted_size }} &bull; {{ $doc->notes ?: $doc->original_filename }}</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <a href="{{ route('my-documents.download', [$doc->id, 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold">Lihat</a>
                            <button type="button" @click='openOtherEdit(@js($doc->only(["id", "title", "notes"])))' class="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 font-bold">Edit</button>
                            <form method="POST" action="{{ route('my-documents.other.destroy', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 font-bold">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada dokumen lainnya.</div>
                @endforelse
            </div>
        @endif

        <!-- DIPLOMA SHEET -->
        <div x-show="showDiplomaModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showDiplomaModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-3 text-xs">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold">Unggah Ijazah PDF</h3>
                    <button type="button" @click="showDiplomaModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form method="POST" action="{{ route('my-documents.diplomas.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="level" x-model="diplomaLevel" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                        @foreach($diplomaLevels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <input type="text" name="institution_name" x-model="diplomaInstitution" placeholder="Nama Sekolah / Universitas" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="graduation_year" x-model="diplomaYear" placeholder="Tahun Lulus" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        <input type="text" name="diploma_number" x-model="diplomaNumber" placeholder="No. Ijazah" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    </div>
                    <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-xs">
                    <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white font-extrabold">Simpan &amp; Sinkronkan</button>
                </form>
            </div>
        </div>

        <!-- OTHER DOCUMENT CREATE / EDIT SHEET -->
        <div x-show="showOtherModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showOtherModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-3 text-xs">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold" x-text="otherMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya'"></h3>
                    <button type="button" @click="showOtherModal = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form method="POST" :action="otherMode === 'edit' && otherId ? '/dokumen-pegawai/other/' + otherId : '{{ route('my-documents.other.store') }}'" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <template x-if="otherMode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="text" name="title" x-model="otherTitle" required placeholder="Judul Dokumen *" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                    <input type="text" name="notes" x-model="otherNotes" placeholder="Keterangan (opsional)" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <input type="file" name="file" accept="application/pdf,.pdf,image/*" :required="otherMode !== 'edit'" onchange="window.compressUnitMobFile(this, 'unitMobDocOptInfo')" class="w-full text-xs">
                    <p id="unitMobDocOptInfo" class="text-[11px] text-[#009846]"></p>
                    <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white font-extrabold">Simpan &amp; Sinkronkan</button>
                </form>
            </div>
        </div>
    </div>
    <script>
    window.compressUnitMobFile = async function(inputEl, infoId) {
        const file = inputEl.files && inputEl.files[0];
        if (!file) return;
        const info = document.getElementById(infoId);
        if (!file.type || !file.type.startsWith('image/') || file.type.includes('svg') || file.size < 250 * 1024) return;
        try {
            const bitmap = await createImageBitmap(file);
            let w = bitmap.width, h = bitmap.height;
            if (w > 1600 || h > 1600) { const s = Math.min(1600 / w, 1600 / h); w = Math.round(w * s); h = Math.round(h * s); }
            const c = document.createElement('canvas'); c.width = w; c.height = h; c.getContext('2d').drawImage(bitmap, 0, 0, w, h);
            const blob = await new Promise(r => c.toBlob(r, 'image/webp', 0.82)) || await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
            if (blob && blob.size < file.size) {
                const f = new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: blob.type });
                const dt = new DataTransfer(); dt.items.add(f); inputEl.files = dt.files;
                if (info) info.textContent = `Diperkecil: ${Math.round(file.size / 1024)} KB -> ${Math.max(1, Math.round(f.size / 1024))} KB`;
            }
        } catch (e) {}
    };
    </script>
</x-mobile-layout>
