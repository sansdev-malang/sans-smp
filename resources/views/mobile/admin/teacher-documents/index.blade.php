<x-mobile-layout :title="'Berkas Guru'" :subtitle="($stats['total'] ?? $documents->total()) . ' dokumen'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        showUpload: false,
        uploadFileName: '',
        uploadFileSize: '',
        formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }
    }">

        <!-- HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Administrasi Perangkat</span>
                <p data-ajax-sync="hero-count" class="text-2xl font-extrabold mt-0.5">{{ $documents->total() }} Berkas</p>
            </div>
            <button type="button" @click="uploadFileName = ''; uploadFileSize = ''; showUpload = true;" class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                <i data-lucide="upload" class="w-4 h-4"></i> Unggah
            </button>
        </section>

        <!-- FILTER -->
        <form method="GET" action="{{ route('teacher-documents.index') }}" class="grid grid-cols-2 gap-2">
            <select name="category" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all">Semua Kategori</option>
                @foreach($categories as $catKey => $catLbl)
                    @php $catVal = is_string($catKey) ? $catKey : $catLbl; @endphp
                    <option value="{{ $catVal }}" @selected($selectedCategory == $catVal)>{{ is_array($catLbl) ? $catVal : $catLbl }}</option>
                @endforeach
            </select>
            <select name="semester" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all">Semua Semester</option>
                @foreach($semesters as $sem)
                    <option value="{{ $sem }}" @selected($selectedSemester == $sem)>{{ $sem }}</option>
                @endforeach
            </select>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-2.5">
            @forelse($documents as $doc)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] text-[10px] font-extrabold">{{ $doc->category }} &bull; {{ $doc->semester }}</span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $doc->title ?? $doc->category }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $doc->teacher?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 shrink-0">{{ ucfirst($doc->status ?? 'submitted') }}</span>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-zinc-800">
                        <a href="{{ route('teacher-documents.download', $doc->id) }}" class="px-3 py-1.5 rounded-xl bg-[#009846] text-white text-[11px] font-bold">Unduh</a>
                        <form method="POST" action="{{ route('teacher-documents.destroy', $doc->id) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Hapus berkas guru ini?')" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 text-[11px] font-bold">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada berkas guru yang diunggah.
                </div>
            @endforelse
        </div>

        @if(method_exists($documents, 'hasPages') && $documents->hasPages())
            <div class="pt-2">{{ $documents->links() }}</div>
        @endif
        </div>

        <!-- UPLOAD SHEET -->
        <div x-show="showUpload" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showUpload = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Unggah Berkas Guru</h3>
                <form method="POST" action="{{ route('teacher-documents.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                    @if($isAdmin)
                        <select name="teacher_id" data-searchable="true" data-search-placeholder="Ketik nama guru..." required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                        </select>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <select name="category" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                            @foreach($categories as $catKey => $catLbl)
                                @php $catVal = is_string($catKey) ? $catKey : $catLbl; @endphp
                                <option value="{{ $catVal }}">{{ is_array($catLbl) ? $catVal : $catLbl }}</option>
                            @endforeach
                        </select>
                        <select name="semester" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                            <option value="Ganjil">Ganjil</option><option value="Genap">Genap</option><option value="Tahunan">Tahunan</option>
                        </select>
                    </div>
                    <input type="text" name="title" placeholder="Judul Berkas" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Berkas Perangkat <span class="text-rose-500">*</span></label>
                        <label for="teacherDocUploadFile"
                               :class="uploadFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                  :class="uploadFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                <i data-lucide="file-up" class="w-5 h-5"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="uploadFileName || 'Ketuk untuk pilih berkas guru'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="uploadFileSize ? ('Ukuran: ' + uploadFileSize + ' • Siap diunggah') : 'PDF, Word, Excel, atau gambar'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="uploadFileName ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="teacherDocUploadFile" type="file" name="file" required
                               @change="const f = $event.target.files?.[0]; uploadFileName = f ? f.name : ''; uploadFileSize = f ? formatBytes(f.size) : '';"
                               class="sr-only">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showUpload = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Unggah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
