<x-mobile-layout title="Tahun Ajaran & Semester" subtitle="Periode Akademik & Evaluasi" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{
        tab: 'years',
        showYearModal: false,
        showSemModal: false,
        editId: null,
        saving: false,
        errMsg: '',
        yearForm: { name: '', code: '', semester: 'ganjil', start_date: '', end_date: '', is_active: false, description: '' },
        semForm: { name: '', code: '', order: '', is_active: false, description: '' },
        openNewYear() {
            this.editId = null; this.errMsg = '';
            this.yearForm = { name: '', code: '', semester: 'ganjil', start_date: '', end_date: '', is_active: false, description: '' };
            this.showYearModal = true;
        },
        openEditYear(y) {
            this.editId = y.id; this.errMsg = '';
            this.yearForm = {
                name: y.name || '', code: y.code || '', semester: y.semester || 'ganjil',
                start_date: (y.start_date || '').substring(0, 10), end_date: (y.end_date || '').substring(0, 10),
                is_active: !!y.is_active, description: y.description || ''
            };
            this.showYearModal = true;
        },
        openNewSem() {
            this.editId = null; this.errMsg = '';
            this.semForm = { name: '', code: '', order: '', is_active: false, description: '' };
            this.showSemModal = true;
        },
        openEditSem(s) {
            this.editId = s.id; this.errMsg = '';
            this.semForm = { name: s.name || '', code: s.code || '', order: s.order || '', is_active: !!s.is_active, description: s.description || '' };
            this.showSemModal = true;
        },
        async submitYear() {
            this.saving = true; this.errMsg = '';
            const url = this.editId ? '{{ url('academic-years') }}/' + this.editId : '{{ route('academic-years.store') }}';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(this.yearForm)
            });
            const data = await res.json();
            this.saving = false;
            if (res.ok && data.success) { location.reload(); }
            else { this.errMsg = data.message || 'Gagal menyimpan tahun ajaran.'; }
        },
        async submitSem() {
            this.saving = true; this.errMsg = '';
            const url = this.editId ? '{{ url('semesters') }}/' + this.editId : '{{ route('semesters.store') }}';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(this.semForm)
            });
            const data = await res.json();
            this.saving = false;
            if (res.ok && data.success) { location.reload(); }
            else { this.errMsg = data.message || 'Gagal menyimpan semester.'; }
        },
        async actionPost(url, confirmText = null) {
            if (confirmText && !confirm(confirmText)) return;
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            if (res.ok && data.success) { location.reload(); }
            else { alert(data.message || 'Operasi gagal.'); }
        }
    }">

        {{-- Active Period Banner --}}
        <div class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-2xl p-4 text-white shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] text-emerald-100 uppercase tracking-wider font-semibold">Periode Aktif Sistem</p>
                    <p class="text-lg font-extrabold mt-0.5">TA {{ $stats['active_year'] }}</p>
                    <p class="text-xs text-emerald-100">Semester {{ $stats['active_semester'] }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-bold font-mono">
                    {{ $stats['total_students'] }} Siswa
                </span>
            </div>
        </div>

        {{-- Tabs & Add Button --}}
        <div class="flex items-center gap-2">
            <div class="flex-1 grid grid-cols-2 gap-1 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800">
                <button type="button" @click="tab = 'years'" :class="tab === 'years' ? 'bg-white dark:bg-slate-800 text-[#009846] font-bold shadow-xs' : 'text-slate-500'" class="py-1.5 rounded-lg text-xs cursor-pointer">
                    Tahun Ajaran ({{ $stats['total_years'] }})
                </button>
                <button type="button" @click="tab = 'semesters'" :class="tab === 'semesters' ? 'bg-white dark:bg-slate-800 text-[#009846] font-bold shadow-xs' : 'text-slate-500'" class="py-1.5 rounded-lg text-xs cursor-pointer">
                    Semester ({{ $stats['total_semesters'] }})
                </button>
            </div>
            <button type="button" @click="tab === 'years' ? openNewYear() : openNewSem()"
                class="h-10 px-3.5 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah</span>
            </button>
        </div>

        {{-- Academic Years List --}}
        <div x-show="tab === 'years'" class="space-y-2.5">
            @forelse($academicYears as $ay)
                <div class="bg-white dark:bg-slate-900 border {{ $ay->is_active ? 'border-[#009846]' : 'border-slate-200 dark:border-slate-800' }} rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ $ay->name }}</h4>
                                @if($ay->is_active)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[10px] font-bold">Aktif</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 capitalize">
                                Semester {{ $ay->semester ?? 'ganjil' }} &bull; {{ $ay->classrooms_count }} Rombel &bull; {{ $ay->active_students_count }} Siswa
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        @if(!$ay->is_active)
                            <button type="button" @click="actionPost('{{ route('academic-years.set-active', $ay->id) }}', 'Aktifkan Tahun Ajaran {{ $ay->name }}?')"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#009846] font-bold cursor-pointer">Aktifkan</button>
                        @endif
                        <button type="button" @click="openEditYear(@js($ay))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        @if(!$ay->is_active)
                            <button type="button" @click="actionPost('{{ route('academic-years.destroy-custom', $ay->id) }}', 'Hapus Tahun Ajaran {{ $ay->name }}?')"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada data tahun ajaran.</div>
            @endforelse
        </div>

        {{-- Semesters List --}}
        <div x-show="tab === 'semesters'" x-cloak class="space-y-2.5">
            @forelse($semesters as $sem)
                <div class="bg-white dark:bg-slate-900 border {{ $sem->is_active ? 'border-[#009846]' : 'border-slate-200 dark:border-slate-800' }} rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $sem->name }}</h4>
                                @if($sem->is_active)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[10px] font-bold">Aktif</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 font-mono">Kode: {{ $sem->code ?: '-' }} &bull; Urutan: {{ $sem->order }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        @if(!$sem->is_active)
                            <button type="button" @click="actionPost('{{ route('semesters.set-active', $sem->id) }}', 'Aktifkan Semester {{ $sem->name }}?')"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#009846] font-bold cursor-pointer">Aktifkan</button>
                        @endif
                        <button type="button" @click="openEditSem(@js($sem))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        @if(!$sem->is_active)
                            <button type="button" @click="actionPost('{{ route('semesters.destroy-custom', $sem->id) }}', 'Hapus Semester {{ $sem->name }}?')"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada data semester.</div>
            @endforelse
        </div>

        {{-- Year Sheet --}}
        <div x-show="showYearModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showYearModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran'"></h3>
                    <button type="button" @click="showYearModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <p x-show="errMsg" class="p-2 rounded-xl bg-rose-50 text-rose-600 font-semibold" x-text="errMsg"></p>
                <form @submit.prevent="submitYear()" class="space-y-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Ajaran (contoh: 2026/2027) *</label>
                        <input type="text" x-model="yearForm.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode</label>
                            <input type="text" x-model="yearForm.code" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Semester</label>
                            <select x-model="yearForm.semester" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="ganjil">Ganjil</option>
                                <option value="genap">Genap</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                            <input type="date" x-model="yearForm.start_date" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                            <input type="date" x-model="yearForm.end_date" class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300 pt-1">
                        <input type="checkbox" x-model="yearForm.is_active" class="rounded text-[#009846]">
                        <span>Jadikan Tahun Ajaran Aktif</span>
                    </label>
                    <button type="submit" :disabled="saving" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer" x-text="saving ? 'Menyimpan...' : 'Simpan Tahun Ajaran'"></button>
                </form>
            </div>
        </div>

        {{-- Semester Sheet --}}
        <div x-show="showSemModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showSemModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editId ? 'Edit Semester' : 'Tambah Semester'"></h3>
                    <button type="button" @click="showSemModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <p x-show="errMsg" class="p-2 rounded-xl bg-rose-50 text-rose-600 font-semibold" x-text="errMsg"></p>
                <form @submit.prevent="submitSem()" class="space-y-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Semester *</label>
                        <input type="text" x-model="semForm.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode</label>
                            <input type="text" x-model="semForm.code" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Urutan</label>
                            <input type="number" x-model="semForm.order" min="1" max="99" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300 pt-1">
                        <input type="checkbox" x-model="semForm.is_active" class="rounded text-[#009846]">
                        <span>Jadikan Semester Aktif</span>
                    </label>
                    <button type="submit" :disabled="saving" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer" x-text="saving ? 'Menyimpan...' : 'Simpan Semester'"></button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
