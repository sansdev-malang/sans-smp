<x-mobile-layout title="Tipe Pegawai" subtitle="Klasifikasi Peran SDM" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{
        showModal: false,
        editMode: false,
        actionUrl: '{{ route('employee-types.store') }}',
        form: { name: '', code: '', description: '' },
        openAdd() {
            this.editMode = false;
            this.actionUrl = '{{ route('employee-types.store') }}';
            this.form = { name: '', code: '', description: '' };
            this.showModal = true;
        },
        openEdit(t) {
            this.editMode = true;
            this.actionUrl = '{{ url('employee-types') }}/' + t.id;
            this.form = { name: t.name || '', code: t.code || '', description: t.description || '' };
            this.showModal = true;
        }
    }">

        <button type="button" @click="openAdd()"
            class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Tipe Pegawai</span>
        </button>

        <div class="space-y-2.5">
            @forelse($employeeTypes as $type)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $type->name }}</h4>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono text-slate-600 dark:text-slate-300">{{ $type->code }}</span>
                        </div>
                        @if(in_array($type->code, ['teacher', 'employee', 'management']))
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[10px] font-bold">Sistem</span>
                        @endif
                    </div>
                    @if($type->description)
                        <p class="text-[11px] text-slate-500">{{ $type->description }}</p>
                    @endif
                    @if(!in_array($type->code, ['teacher', 'employee', 'management']))
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                            <button type="button" @click="openEdit(@js($type))"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                            <form method="POST" action="{{ route('employee-types.destroy', $type->id) }}" onsubmit="return confirm('Hapus tipe pegawai ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada tipe pegawai.</div>
            @endforelse
        </div>

        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Tipe Pegawai' : 'Tambah Tipe Pegawai'"></h3>
                    <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <form :action="actionUrl" method="POST" class="space-y-2.5">
                    @csrf
                    <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Tipe *</label>
                        <input type="text" name="name" x-model="form.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode / Slug (Opsional)</label>
                        <input type="text" name="code" x-model="form.code" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Deskripsi</label>
                        <textarea name="description" x-model="form.description" rows="2" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800"></textarea>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer">Simpan Tipe</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
