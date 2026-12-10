<x-mobile-layout title="Rombongan Belajar" subtitle="Rombel, Kuota & Wali Kelas" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        classLevelId: {{ (int) (request('class_level_id') ?: 0) }},
        showModal: false,
        showStudentsModal: false,
        rosterClassroom: '',
        rosterStudents: [],
        editId: null,
        saving: false,
        errMsg: '',
        form: {
            name: '', code: '', class_level_id: '{{ $classLevels->first()?->id ?? '' }}',
            academic_year_id: '{{ $selectedYearId }}', homeroom_teacher_id: '', capacity: 28, is_active: true, description: ''
        },
        openNew() {
            this.editId = null; this.errMsg = '';
            this.form = {
                name: '', code: '', class_level_id: '{{ $classLevels->first()?->id ?? '' }}',
                academic_year_id: '{{ $selectedYearId }}', homeroom_teacher_id: '', capacity: 28, is_active: true, description: ''
            };
            this.showModal = true;
        },
        openEdit(cr) {
            this.editId = cr.id; this.errMsg = '';
            this.form = {
                name: cr.name || '', code: cr.code || '',
                class_level_id: String(cr.class_level_id || ''),
                academic_year_id: String(cr.academic_year_id || '{{ $selectedYearId }}'),
                homeroom_teacher_id: cr.homeroom_teacher_id ? String(cr.homeroom_teacher_id) : '',
                capacity: cr.capacity || 28, is_active: !!cr.is_active, description: cr.description || ''
            };
            this.showModal = true;
        },
        async submitForm() {
            this.saving = true; this.errMsg = '';
            const url = this.editId ? '{{ url('classrooms') }}/' + this.editId : '{{ route('classrooms.store') }}';
            const payload = this.editId ? { ...this.form, _method: 'PUT' } : this.form;
            if (!payload.homeroom_teacher_id) payload.homeroom_teacher_id = null;
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            this.saving = false;
            if (res.ok && data.success) location.reload();
            else this.errMsg = data.message || 'Gagal menyimpan rombongan belajar.';
        },
        async viewStudents(id, name) {
            this.rosterClassroom = name;
            this.rosterStudents = [];
            this.showStudentsModal = true;
            const res = await fetch('{{ url('classrooms') }}/' + id + '/students', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.success) this.rosterStudents = data.students || [];
        },
        async deleteRoom(id, name) {
            if (!confirm('Hapus kelas ' + name + '?')) return;
            const res = await fetch('{{ url('classrooms') }}/' + id, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            if (res.ok && data.success) location.reload();
            else alert(data.message || 'Gagal menghapus kelas.');
        }
    }">

        {{-- Stats --}}
        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-slate-500 uppercase font-semibold">Rombongan Belajar</p>
                <p class="text-lg font-extrabold font-mono text-slate-900 dark:text-white">{{ $stats['total_classrooms'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-emerald-600 uppercase font-semibold">Terisi / Kuota</p>
                <p class="text-lg font-extrabold font-mono text-[#009846]">{{ $stats['total_enrolled'] }}/{{ $stats['total_capacity'] }} ({{ $stats['occupancy_rate'] }}%)</p>
            </div>
        </div>

        {{-- Filter & Add --}}
        <form method="GET" action="{{ route('classrooms.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="flex gap-2">
                <select name="academic_year_id" onchange="this.form.submit()" class="flex-1 h-10 px-3 text-xs font-bold rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ (int)$selectedYearId === (int)$ay->id ? 'selected' : '' }}>
                            TA {{ $ay->name }} {{ $ay->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
                <button type="button" @click="openNew()"
                    class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama kelas..."
                        class="w-full h-11 pl-10 pr-3.5 text-xs font-medium rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
        </form>

        <div data-ajax-results class="space-y-3.5">
        {{-- Class Level Filter --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <button type="button" @click="classLevelId = 0" :class="classLevelId == 0 ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">Semua</button>
            @foreach($classLevels as $lvl)
                <button type="button" @click="classLevelId = {{ $lvl->id }}" :class="classLevelId == {{ $lvl->id }} ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">{{ $lvl->name }}</button>
            @endforeach
        </div>

        {{-- Classrooms Cards --}}
        <div class="space-y-2.5">
            @forelse($classrooms as $cr)
                @php
                    $crLevelId = (int) ($cr->class_level_id ?: 0);
                    $enrolled = $cr->active_students_count ?? 0;
                    $cap = max(1, (int)$cr->capacity);
                    $pct = min(100, round(($enrolled / $cap) * 100));
                @endphp
                <div x-show="classLevelId == 0 || classLevelId == {{ $crLevelId }}"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#009846] text-[10px] font-bold">{{ $cr->classLevel?->name ?? '-' }}</span>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $cr->name }}</h4>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                Wali Kelas: <strong class="text-slate-700 dark:text-slate-300">{{ $cr->homeroomTeacher?->name ?? 'Belum ditugaskan' }}</strong>
                            </p>
                        </div>
                        <span class="font-mono text-xs font-bold text-[#009846] shrink-0">{{ $enrolled }}/{{ $cr->capacity }}</span>
                    </div>

                    <div class="h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-rose-500' : 'bg-[#009846]' }}" style="width: {{ $pct }}%"></div>
                    </div>

                    <div class="flex items-center justify-end gap-1.5 pt-1 text-[11px]">
                        <button type="button" @click="viewStudents({{ $cr->id }}, @js($cr->name))"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Siswa ({{ $enrolled }})</button>
                        <button type="button" @click="openEdit(@js($cr))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        <button type="button" @click="deleteRoom({{ $cr->id }}, @js($cr->name))"
                            class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada rombongan belajar.</div>
            @endforelse
        </div>
        </div>

        {{-- Roster Sheet --}}
        <div x-show="showStudentsModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showStudentsModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[80vh] flex flex-col overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="'Siswa: ' + rosterClassroom"></h3>
                    <button type="button" @click="showStudentsModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <div class="p-4 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <template x-for="(st, i) in rosterStudents" :key="st.id">
                        <div class="py-2 flex items-center justify-between">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white" x-text="(i + 1) + '. ' + st.full_name"></p>
                                <p class="text-[10px] font-mono text-slate-400" x-text="'NIS: ' + (st.nis || '-')"></p>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold" x-text="st.gender"></span>
                        </div>
                    </template>
                    <p x-show="rosterStudents.length === 0" class="py-6 text-center text-slate-400">Belum ada siswa di kelas ini.</p>
                </div>
            </div>
        </div>

        {{-- Create/Edit Form Sheet --}}
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[88vh] overflow-y-auto p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editId ? 'Edit Rombongan Belajar' : 'Tambah Rombongan Belajar'"></h3>
                    <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <p x-show="errMsg" class="p-2 rounded-xl bg-rose-50 text-rose-600 font-semibold" x-text="errMsg"></p>
                <form @submit.prevent="submitForm()" class="space-y-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Kelas *</label>
                        <input type="text" x-model="form.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tingkat Kelas *</label>
                            <select x-model="form.class_level_id" required class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                @foreach($classLevels as $lvl)
                                    <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Ajaran *</label>
                            <select x-model="form.academic_year_id" required class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                @foreach($academicYears as $ay)
                                    <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Wali Kelas</label>
                            <select x-model="form.homeroom_teacher_id" data-searchable="true" data-search-placeholder="Ketik nama wali kelas..." class="w-full h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="">Belum Ditentukan</option>
                                @foreach($teachers as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kapasitas *</label>
                            <input type="number" x-model="form.capacity" min="1" max="100" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300">
                        <input type="checkbox" x-model="form.is_active" class="rounded text-[#009846]">
                        <span>Aktif</span>
                    </label>
                    <button type="submit" :disabled="saving" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer" x-text="saving ? 'Menyimpan...' : 'Simpan Kelas'"></button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
