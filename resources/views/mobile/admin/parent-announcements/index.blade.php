<x-mobile-layout title="Pengumuman Wali Murid" subtitle="Siaran Portal Wali SMP" :backUrl="route('mobile.menu')">
    <div class="space-y-3.5" x-data="{
        showModal: false,
        editMode: false,
        actionUrl: '{{ route('parent-announcements.store') }}',
        form: {
            title: '',
            category: 'umum',
            target_type: 'all',
            target_classroom_ids: [],
            content: '',
            publish_date_input: '',
            expiry_date_input: '',
            is_active: true,
            is_pinned: false
        },
        openCreate() {
            this.editMode = false;
            this.actionUrl = '{{ route('parent-announcements.store') }}';
            this.form = { title: '', category: 'umum', target_type: 'all', target_classroom_ids: [], content: '', publish_date_input: '', expiry_date_input: '', is_active: true, is_pinned: false };
            this.showModal = true;
        },
        openEdit(item) {
            this.editMode = true;
            this.actionUrl = '{{ url('parent-announcements') }}/' + item.id;
            this.form = {
                title: item.title,
                category: item.category,
                target_type: item.target_type,
                target_classroom_ids: (item.target_classroom_ids || []).map(String),
                content: item.content,
                publish_date_input: item.publish_date_input || '',
                expiry_date_input: item.expiry_date_input || '',
                is_active: !!item.is_active,
                is_pinned: !!item.is_pinned
            };
            this.showModal = true;
        }
    }">

        {{-- Stats Row --}}
        <div class="grid grid-cols-4 gap-2 text-center">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-slate-400">Total</p>
                <p class="text-base font-extrabold text-slate-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-emerald-600">Aktif</p>
                <p class="text-base font-extrabold text-[#009846]">{{ $stats['active'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-blue-600">Rombel</p>
                <p class="text-base font-extrabold text-blue-600">{{ $stats['targeted'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2.5">
                <p class="text-[10px] text-amber-600">Pin</p>
                <p class="text-base font-extrabold text-amber-600">{{ $stats['pinned'] }}</p>
            </div>
        </div>

        {{-- Action Button & Filters --}}
        <button type="button" @click="openCreate()"
            class="w-full h-10 rounded-xl bg-[#009846] hover:bg-[#007a38] text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Buat Pengumuman Wali</span>
        </button>

        <form method="GET" action="{{ route('parent-announcements.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi..."
                    class="flex-1 h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-slate-800 text-white text-xs font-semibold">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="category" onchange="this.form.submit()" class="h-8 px-2.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                    <option value="all">Semua Kategori</option>
                    @foreach(['umum' => 'Umum', 'akademik' => 'Akademik', 'kegiatan' => 'Kegiatan', 'keuangan' => 'Keuangan', 'penting' => 'Penting'] as $k => $v)
                        <option value="{{ $k }}" {{ request('category') === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="h-8 px-2.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                    <option value="all">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
        </form>

        {{-- Announcements List --}}
        <div class="space-y-2.5">
            @forelse($announcements as $item)
                @php
                    $targetNames = [];
                    if ($item->target_type === 'classrooms' && is_array($item->target_classroom_ids)) {
                        foreach ($item->target_classroom_ids as $cid) {
                            if (isset($classroomMap[$cid])) $targetNames[] = $classroomMap[$cid];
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
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 space-y-2 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($item->is_pinned)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-bold">PIN</span>
                                @endif
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-semibold capitalize">{{ $item->category }}</span>
                            </div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $item->title }}</h4>
                        </div>
                        <form action="{{ route('parent-announcements.toggle', $item->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold cursor-pointer {{ $item->is_active ? 'bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                    </div>

                    <p class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2">{{ strip_tags($item->content) }}</p>

                    <div class="flex flex-wrap items-center gap-1 text-[10px]">
                        @if($item->target_type === 'classrooms' && !empty($targetNames))
                            @foreach($targetNames as $cName)
                                <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-300 font-semibold">{{ $cName }}</span>
                            @endforeach
                        @else
                            <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-300 font-semibold">Seluruh Wali Murid</span>
                        @endif
                    </div>

                    @if($item->attachment)
                        <a href="{{ route('parent-announcements.download', $item->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#009846]">
                            <i data-lucide="paperclip" class="w-3 h-3"></i>
                            <span>{{ basename($item->attachment) }}</span>
                        </a>
                    @endif

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <span class="text-slate-400">{{ ($item->publish_date ?? $item->created_at)->translatedFormat('d M Y H:i') }}</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="openEdit(@js($payload))"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('parent-announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman wali murid ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Belum ada pengumuman wali murid.
                </div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="pt-1">{{ $announcements->links() }}</div>
        @endif

        {{-- Bottom Sheet Modal Create/Edit --}}
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[88vh] overflow-y-auto p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Pengumuman Wali' : 'Buat Pengumuman Wali'"></h3>
                    <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="actionUrl" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul *</label>
                        <input type="text" name="title" x-model="form.title" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori</label>
                            <select name="category" x-model="form.category" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                                <option value="umum">Umum</option>
                                <option value="akademik">Akademik</option>
                                <option value="kegiatan">Kegiatan</option>
                                <option value="keuangan">Keuangan</option>
                                <option value="penting">Penting</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Target</label>
                            <select name="target_type" x-model="form.target_type" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                                <option value="all">Semua Wali</option>
                                <option value="classrooms">Rombel Tertentu</option>
                            </select>
                        </div>
                    </div>

                    <div x-show="form.target_type === 'classrooms'" class="border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 max-h-36 overflow-y-auto grid grid-cols-2 gap-1.5">
                        @foreach($classrooms as $cr)
                            <label class="flex items-center gap-1.5 text-[11px] text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="target_classroom_ids[]" value="{{ $cr->id }}" x-model="form.target_classroom_ids" class="rounded text-[#009846]">
                                <span class="truncate">{{ $cr->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Isi Pengumuman *</label>
                        <textarea name="content" rows="4" x-model="form.content" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Tayang</label>
                            <input type="datetime-local" name="publish_date" x-model="form.publish_date_input" class="w-full h-9 px-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Berakhir</label>
                            <input type="date" name="expiry_date" x-model="form.expiry_date_input" class="w-full h-9 px-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Lampiran (PDF/Gambar)</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-[11px] text-slate-500">
                    </div>

                    <div class="flex items-center gap-4 pt-1">
                        <label class="flex items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-[#009846]">
                            <span>Aktif Tayang</span>
                        </label>
                        <label class="flex items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="is_pinned" value="1" x-model="form.is_pinned" class="rounded text-[#009846]">
                            <span>Sematkan (Pin)</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold shadow-sm cursor-pointer">
                        Simpan Pengumuman
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
