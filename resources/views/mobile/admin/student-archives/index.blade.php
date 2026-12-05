<x-mobile-layout :title="'Arsip Siswa'" :subtitle="$students->count() . ' siswa (' . ($stats['percentage'] ?? 0) . '% lengkap)'">
    <div class="p-4 space-y-4" x-data="{ uploadModal: false, studentId: '', studentName: '', docType: 'akta_kelahiran' }">

        <!-- FILTER -->
        <form method="GET" action="{{ route('student-archives.index') }}" class="space-y-2">
            <div class="flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama siswa / NIS..."
                       class="flex-1 h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="classroom_id" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="all" @selected($selectedClassroomId === 'all')>Semua Rombel</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                    <option value="complete" @selected($statusFilter === 'complete')>Lengkap ({{ $stats['complete'] }})</option>
                    <option value="incomplete" @selected($statusFilter === 'incomplete')>Kurang ({{ $stats['incomplete'] }})</option>
                </select>
            </div>
        </form>

        <!-- LIST -->
        <div class="space-y-3">
            @forelse($students as $st)
                @php $cl = $st->document_checklist; @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIS {{ $st->nis ?? '-' }} &bull; {{ $st->classroom?->name ?? '-' }}</p>
                        </div>
                        <button type="button" @click="studentId = {{ $st->id }}; studentName = @js($st->full_name); docType = 'akta_kelahiran'; uploadModal = true;"
                                class="px-3 py-1.5 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0">
                            + Berkas
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                        @if($cl['akta'])
                            <a href="{{ $cl['akta']['url'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ Akta</a>
                        @else
                            <button type="button" @click="studentId = {{ $st->id }}; studentName = @js($st->full_name); docType = 'akta_kelahiran'; uploadModal = true;" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ Akta</button>
                        @endif
                        @if($cl['kk'])
                            <a href="{{ $cl['kk']['url'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ KK</a>
                        @else
                            <button type="button" @click="studentId = {{ $st->id }}; studentName = @js($st->full_name); docType = 'kartu_keluarga'; uploadModal = true;" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ KK</button>
                        @endif
                        @if($cl['foto'])
                            <a href="{{ $cl['foto'] }}" target="_blank" class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846]">✓ Foto</a>
                        @else
                            <button type="button" @click="studentId = {{ $st->id }}; studentName = @js($st->full_name); docType = 'pas_foto'; uploadModal = true;" class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600">+ Foto</button>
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
        <div x-show="uploadModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="uploadModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Arsipkan Berkas: <span x-text="studentName"></span></h3>
                <form method="POST" action="{{ route('student-archives.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="hidden" name="student_id" :value="studentId">
                    <select name="document_type" x-model="docType" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($documentTypes as $dtKey => $dtLabel)
                            <option value="{{ $dtKey }}">{{ is_array($dtLabel) ? ($dtLabel['label'] ?? $dtKey) : $dtLabel }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="title" required placeholder="Judul Dokumen (misal: Akta Kelahiran)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <input type="file" name="file" required class="w-full text-xs text-slate-500">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="uploadModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Berkas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
