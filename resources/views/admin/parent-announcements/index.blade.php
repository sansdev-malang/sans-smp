<x-admin-layout>
    <div x-data="{
        showModal: false,
        editMode: false,
        actionUrl: '{{ route('parent-announcements.store') }}',
        form: {
            id: null,
            title: '',
            category: 'umum',
            target_type: 'all',
            target_classroom_ids: [],
            content: '',
            publish_date: '{{ now()->format('Y-m-d\TH:i') }}',
            expiry_date: '',
            is_active: true,
            is_pinned: false,
        },
        openCreate() {
            this.editMode = false;
            this.actionUrl = '{{ route('parent-announcements.store') }}';
            this.form = {
                id: null,
                title: '',
                category: 'umum',
                target_type: 'all',
                target_classroom_ids: [],
                content: '',
                publish_date: '{{ now()->format('Y-m-d\TH:i') }}',
                expiry_date: '',
                is_active: true,
                is_pinned: false,
            };
            this.showModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        openEdit(item) {
            this.editMode = true;
            this.actionUrl = '{{ url('parent-announcements') }}/' + item.id;
            this.form = {
                id: item.id,
                title: item.title,
                category: item.category || 'umum',
                target_type: item.target_type || 'all',
                target_classroom_ids: Array.isArray(item.target_classroom_ids) ? item.target_classroom_ids.map(String) : [],
                content: item.content || '',
                publish_date: item.publish_date_input || '{{ now()->format('Y-m-d\TH:i') }}',
                expiry_date: item.expiry_date_input || '',
                is_active: Boolean(item.is_active),
                is_pinned: Boolean(item.is_pinned),
            };
            this.showModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        }
    }" class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">

        <!-- Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Pengumuman Wali Murid</h1>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Kelola pengumuman resmi khusus portal wali murid (terpisah dari pengumuman internal pegawai).
                </p>
            </div>
            <div>
                <button type="button" @click="openCreate()"
                    class="h-9 px-3.5 inline-flex items-center gap-1.5 text-xs font-semibold rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Buat Pengumuman Wali</span>
                </button>
            </div>
        </section>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                <p class="font-bold">Periksa kembali inputan Anda:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                <p class="text-[11px] font-medium text-slate-500">Total Pengumuman</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $stats['total'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-emerald-200/70 dark:border-emerald-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Aktif Ditampilkan</p>
                <p class="text-xl font-bold text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $stats['active'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-indigo-200/70 dark:border-indigo-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400">Target Rombel Tertentu</p>
                <p class="text-xl font-bold text-indigo-700 dark:text-indigo-300 mt-0.5">{{ $stats['targeted'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-amber-200/70 dark:border-amber-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Disematkan (Pinned)</p>
                <p class="text-xl font-bold text-amber-700 dark:text-amber-300 mt-0.5">{{ $stats['pinned'] }}</p>
            </div>
        </div>

        <!-- Filter & Table -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
            <form method="GET" action="{{ route('parent-announcements.index') }}" class="p-3.5 sm:p-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-2.5">
                <div class="flex-1 min-w-[200px]">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi pengumuman..."
                        class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>
                <select name="category" onchange="this.form.submit()" class="h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 cursor-pointer">
                    <option value="all">Semua Kategori</option>
                    <option value="umum" {{ request('category') === 'umum' ? 'selected' : '' }}>Umum</option>
                    <option value="akademik" {{ request('category') === 'akademik' ? 'selected' : '' }}>Akademik</option>
                    <option value="kegiatan" {{ request('category') === 'kegiatan' ? 'selected' : '' }}>Kegiatan</option>
                    <option value="keuangan" {{ request('category') === 'keuangan' ? 'selected' : '' }}>Keuangan</option>
                    <option value="penting" {{ request('category') === 'penting' ? 'selected' : '' }}>Penting / Urgent</option>
                </select>
                <select name="status" onchange="this.form.submit()" class="h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif / Arsip</option>
                </select>
                <button type="submit" class="h-9 px-3.5 text-xs font-semibold rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer">
                    Cari
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-950/60 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Pengumuman</th>
                            <th class="px-4 py-3">Target Wali Murid</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Jadwal Tayang</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800 text-xs">
                        @forelse($announcements as $item)
                            @php
                                $targetNames = [];
                                if ($item->target_type === 'classrooms' && is_array($item->target_classroom_ids)) {
                                    foreach ($item->target_classroom_ids as $cid) {
                                        if (isset($classroomMap[$cid])) {
                                            $targetNames[] = $classroomMap[$cid];
                                        }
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
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3.5 max-w-sm">
                                    <div class="flex items-start gap-2">
                                        @if($item->is_pinned)
                                            <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[10px] font-bold shrink-0" title="Disematkan">
                                                Pin
                                            </span>
                                        @endif
                                        <div class="min-w-0 space-y-0.5">
                                            <p class="font-bold text-slate-900 dark:text-slate-100 leading-snug">{{ $item->title }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ strip_tags($item->content) }}</p>
                                            @if($item->attachment)
                                                <a href="{{ route('parent-announcements.download', $item->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline pt-0.5">
                                                    <i data-lucide="paperclip" class="w-3 h-3"></i>
                                                    <span>{{ basename($item->attachment) }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($item->target_type === 'classrooms' && !empty($targetNames))
                                        <div class="flex flex-wrap gap-1 max-w-[200px]">
                                            @foreach($targetNames as $cName)
                                                <span class="px-2 py-0.5 rounded-md bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 text-[10px] font-semibold">
                                                    {{ $cName }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 text-[11px] font-semibold">
                                            Seluruh Wali Murid Unit
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-semibold capitalize">
                                        {{ $item->category }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <div>Terbit: {{ ($item->publish_date ?? $item->created_at)->translatedFormat('d M Y H:i') }}</div>
                                    @if($item->expiry_date)
                                        <div>Berakhir: {{ $item->expiry_date->translatedFormat('d M Y') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <form action="{{ route('parent-announcements.toggle', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold cursor-pointer transition-colors {{ $item->is_active ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEdit(@js($payload))"
                                            class="h-7.5 px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-semibold cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('parent-announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman wali murid ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="h-7.5 px-2.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada pengumuman wali murid. Klik <strong>Buat Pengumuman Wali</strong> untuk menerbitkan informasi khusus wali murid.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($announcements->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $announcements->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Create / Edit -->
        <div x-show="showModal" x-cloak style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div @click.away="showModal = false" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Pengumuman Wali Murid' : 'Buat Pengumuman Wali Murid'"></h3>
                    <button type="button" @click="showModal = false" class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="actionUrl" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul Pengumuman <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" x-model="form.title" required
                            placeholder="Contoh: Edaran Pengambilan Rapor Semester Ganjil"
                            class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori <span class="text-rose-500">*</span></label>
                            <select name="category" x-model="form.category" class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                                <option value="umum">Umum / Edaran</option>
                                <option value="akademik">Akademik / Kurikulum</option>
                                <option value="kegiatan">Kegiatan Sekolah</option>
                                <option value="keuangan">Administrasi / Keuangan</option>
                                <option value="penting">Penting / Mendesak</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Target Penerima <span class="text-rose-500">*</span></label>
                            <select name="target_type" x-model="form.target_type" class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                                <option value="all">Seluruh Wali Murid Unit</option>
                                <option value="classrooms">Rombel / Kelas Tertentu</option>
                            </select>
                        </div>
                    </div>

                    <!-- Pilih Rombel jika target_type === classrooms -->
                    <div x-show="form.target_type === 'classrooms'" x-cloak class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-900 bg-indigo-50/40 dark:bg-indigo-950/20 space-y-2">
                        <p class="text-[11px] font-bold text-indigo-800 dark:text-indigo-300">Pilih Rombel / Kelas Tujuan:</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-40 overflow-y-auto">
                            @foreach($classrooms as $cls)
                                <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" name="target_classroom_ids[]" value="{{ $cls->id }}" x-model="form.target_classroom_ids"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span class="truncate">{{ $cls->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Isi Pengumuman <span class="text-rose-500">*</span></label>
                        <textarea name="content" x-model="form.content" rows="5" required
                            placeholder="Tuliskan isi informasi atau surat edaran resmi untuk wali murid..."
                            class="w-full p-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Publikasi</label>
                            <input type="datetime-local" name="publish_date" x-model="form.publish_date"
                                class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Berakhir <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <input type="date" name="expiry_date" x-model="form.expiry_date"
                                class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Lampiran Surat / Gambar <span class="text-slate-400 font-normal">(Opsional, PDF/JPG/PNG maks 5MB)</span></label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 border border-slate-200 dark:border-slate-700 rounded-xl p-1">
                    </div>

                    <div class="flex flex-wrap items-center gap-5 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-emerald-600">
                            <span>Aktif / Terbitkan ke Wali Murid</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_pinned" value="1" x-model="form.is_pinned" class="rounded border-slate-300 text-amber-500">
                            <span>Sematkan di Paling Atas (Pin)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="showModal = false" class="h-9 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-9 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                            <span x-text="editMode ? 'Simpan Perubahan' : 'Terbitkan Pengumuman'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
