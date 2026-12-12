<x-mobile-layout title="Tingkat Kelas" subtitle="Master Tingkat Kelas SMP" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        showModal: false,
        editId: null,
        saving: false,
        errMsg: '',
        form: { name: '', code: '', order: '', is_active: true, description: '' },
        openNew() {
            this.editId = null; this.errMsg = '';
            this.form = { name: '', code: '', order: '', is_active: true, description: '' };
            this.showModal = true;
        },
        openEdit(lvl) {
            this.editId = lvl.id; this.errMsg = '';
            this.form = { name: lvl.name || '', code: lvl.code || '', order: lvl.order || '', is_active: !!lvl.is_active, description: lvl.description || '' };
            this.showModal = true;
        },
        async submitForm() {
            this.saving = true; this.errMsg = '';
            const url = this.editId ? '{{ url('class-levels') }}/' + this.editId : '{{ route('class-levels.store') }}';
            const payload = this.editId ? { ...this.form, _method: 'PUT' } : this.form;
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            this.saving = false;
            if (res.ok && data.success) location.reload();
            else this.errMsg = data.message || 'Gagal menyimpan tingkat kelas.';
        },
        async deleteLevel(id, name) {
            if (!confirm('Hapus tingkat kelas ' + name + '?')) return;
            const res = await fetch('{{ url('class-levels') }}/' + id, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            if (res.ok && data.success) location.reload();
            else alert(data.message || 'Gagal menghapus tingkat kelas.');
        }
    }">

        {{-- Stats --}}
        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-slate-500 uppercase font-semibold">Tingkat / Rombel</p>
                <p class="text-lg font-extrabold font-mono text-slate-900 dark:text-white">{{ $stats['total_levels'] }} / {{ $stats['total_classrooms'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-emerald-600 dark:text-emerald-400 uppercase font-semibold">Siswa / Kapasitas</p>
                <p class="text-lg font-extrabold font-mono text-[#009846] dark:text-emerald-400">{{ $stats['total_students'] }} / {{ $stats['total_capacity'] }}</p>
            </div>
        </div>

        {{-- Actions & Year Selector --}}
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('class-levels.index') }}" class="flex-1 min-w-0">
                <select name="academic_year_id" onchange="this.form.submit()" class="w-full h-10 px-3 text-xs font-bold rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ (int)$selectedYearId === (int)$ay->id ? 'selected' : '' }}>
                            TA {{ $ay->name }} {{ $ay->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <button type="button" @click="openNew()"
                class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah</span>
            </button>
        </div>

        {{-- Levels List --}}
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($classLevels as $lvl)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[10px] font-bold">{{ $lvl->code ?: ('Lv ' . $lvl->order) }}</span>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $lvl->name }}</h4>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                {{ $lvl->classrooms->count() }} Rombel &bull; {{ $lvl->active_students_count }} Siswa Aktif
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $lvl->is_active ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                            {{ $lvl->is_active ? 'Aktif' : 'Non-aktif' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <button type="button" @click="openEdit(@js($lvl))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        <button type="button" @click="deleteLevel({{ $lvl->id }}, @js($lvl->name))"
                            class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada tingkat kelas.</div>
            @endforelse
        </div>
        </div>

        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editId ? 'Edit Tingkat Kelas' : 'Tambah Tingkat Kelas'"></h3>
                    <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <p x-show="errMsg" class="p-2 rounded-xl bg-rose-50 text-rose-600 font-semibold" x-text="errMsg"></p>
                <form @submit.prevent="submitForm()" class="space-y-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Tingkat Kelas *</label>
                        <input type="text" x-model="form.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode</label>
                            <input type="text" x-model="form.code" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Urutan</label>
                            <input type="number" x-model="form.order" min="1" max="99" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300">
                        <input type="checkbox" x-model="form.is_active" class="rounded text-[#009846]">
                        <span>Aktif</span>
                    </label>
                    <button type="submit" :disabled="saving" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer" x-text="saving ? 'Menyimpan...' : 'Simpan Tingkat Kelas'"></button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
