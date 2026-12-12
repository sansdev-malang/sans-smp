<x-mobile-layout :title="'Penugasan Guru'" :subtitle="($stats['total_assignments'] ?? $assignments->total()) . ' penugasan'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        showAdd: false,
        togglingId: null,
        async toggleStatus(id, url) {
            this.togglingId = id;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (res.ok && data.success) { window.location.reload(); return; }
                alert(data.message || 'Gagal mengubah status penugasan.');
            } catch (e) {
                alert('Gagal terhubung ke server.');
            } finally {
                this.togglingId = null;
            }
        }
    }">

        <!-- ACTION HEADER -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-2">
            <div data-ajax-sync="hero-count">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Penugasan & Wali Kelas</span>
                <p class="text-xl font-extrabold mt-0.5">{{ $stats['total_teachers'] ?? $assignments->total() }} Aktif</p>
            </div>
            <div class="flex items-center gap-1.5">
                <form method="POST" action="{{ route('homeroom-assignments.sync-classrooms') }}" class="m-0">
                    @csrf
                    <span data-ajax-sync="sync-year-hidden">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                    </span>
                    <button type="submit" class="h-10 px-3 rounded-xl bg-white/15 border border-white/25 text-xs font-bold">Sinkron</button>
                </form>
                <button type="button" @click="showAdd = true" class="h-10 px-3.5 rounded-xl bg-white text-[#009846] text-xs font-extrabold">+ Tugas</button>
            </div>
        </section>

        <!-- FILTER -->
        <form method="GET" action="{{ route('homeroom-assignments.index') }}" class="grid grid-cols-2 gap-2">
            <select name="academic_year_id" onchange="this.form.submit()" class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" @selected($selectedYearId == $yr->id)>{{ $yr->name }}</option>
                @endforeach
            </select>
            <select name="role" onchange="this.form.submit()" class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all" @selected($selectedRole === 'all')>Semua Peran</option>
                <option value="wali_kelas" @selected($selectedRole === 'wali_kelas')>Wali Kelas</option>
                <option value="guru_kelas" @selected($selectedRole === 'guru_kelas')>Guru Kelas</option>
                <option value="gpk" @selected($selectedRole === 'gpk')>GPK</option>
                <option value="gpq" @selected($selectedRole === 'gpq')>GPQ</option>
                <option value="guru_mapel" @selected($selectedRole === 'guru_mapel')>Guru Mapel</option>
            </select>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-2.5">
            @forelse($assignments as $asg)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $asg->employee?->name ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                {{ strtoupper(str_replace('_', ' ', $asg->role)) }} &bull; {{ $asg->classroom?->name ?? ($asg->classLevel?->name ?? 'Lintas Kelas') }}
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $asg->is_active ? 'bg-emerald-100 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                            {{ $asg->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-zinc-800">
                        <button type="button" @click="toggleStatus({{ $asg->id }}, '{{ route('homeroom-assignments.toggle-status', $asg->id) }}')" :disabled="togglingId === {{ $asg->id }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-[11px] font-bold disabled:opacity-50">
                            <span x-text="togglingId === {{ $asg->id }} ? 'Memproses...' : '{{ $asg->is_active ? 'Nonaktifkan' : 'Aktifkan' }}'"></span>
                        </button>
                        <form method="POST" action="{{ route('homeroom-assignments.destroy', $asg->id) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Hapus penugasan guru ini?')" class="px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 text-[11px] font-bold">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data penugasan guru.
                </div>
            @endforelse
        </div>

        @if(method_exists($assignments, 'hasPages') && $assignments->hasPages())
            <div class="pt-2">{{ $assignments->links() }}</div>
        @endif
        </div>

        <!-- ADD SHEET -->
        <div x-show="showAdd" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAdd = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tambah Penugasan Guru</h3>
                <form method="POST" action="{{ route('homeroom-assignments.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                    <input type="hidden" name="is_active" value="1">
                    <select name="employee_id" data-searchable="true" data-search-placeholder="Ketik nama guru..." required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    </select>
                    <select name="role" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="wali_kelas">Wali Kelas</option>
                        <option value="guru_kelas">Guru Kelas</option>
                        <option value="gpk">GPK</option>
                        <option value="gpq">GPQ</option>
                        <option value="guru_mapel">Guru Mapel</option>
                    </select>
                    <select name="classroom_id" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Rombel --</option>
                        @foreach($classrooms as $cls)<option value="{{ $cls->id }}">{{ $cls->name }}</option>@endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showAdd = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
