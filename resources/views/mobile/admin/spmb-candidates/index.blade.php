@php
    $enrollYears = $masterAcademicYears ?? ($uniqueAcademicYears ?? \App\Models\AcademicYear::orderBy('name', 'desc')->get());
    $enrollClassrooms = $masterClassrooms ?? \App\Models\Classroom::where('is_active', true)->orderBy('class_level_id')->orderBy('name')->get();
@endphp
<x-mobile-layout :title="'Pendaftar SPMB'" :subtitle="($stats['total'] ?? $candidates->total()) . ' calon siswa'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ enrollModal: false, enrollCandId: '', enrollName: '' }">

        <!-- HERO + SYNC -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Sinkronisasi SPMB SMP</span>
                    <p data-ajax-sync="hero-count" class="text-2xl font-extrabold mt-0.5">{{ $candidates->total() }} Pendaftar</p>
                </div>
                <button type="button" onclick="syncMobileSpmb()" class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sinkron
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Terverifikasi</span><span class="text-sm font-extrabold">{{ $stats['verified'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Lunas</span><span class="text-sm font-extrabold">{{ $stats['paid'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Masuk Rombel</span><span class="text-sm font-extrabold">{{ $stats['enrolled'] ?? '-' }}</span></div>
            </div>
        </section>

        <!-- SEARCH -->
        <form method="GET" action="{{ route('spmb.candidates.index') }}" class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pendaftar / no. reg..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-3">
            @forelse($candidates as $cand)
                @php $isEnrolled = !empty($cand->student_id); @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $cand->candidate_name ?? $cand->full_name ?? $cand->name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                {{ $cand->registration_number ?? '-' }} &bull; {{ $cand->target_grade ?? $cand->unit_code ?? 'SMP' }}
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $isEnrolled ? 'bg-emerald-100 text-[#009846]' : 'bg-amber-100 text-amber-700' }}">
                            {{ $isEnrolled ? 'Sudah Siswa' : ($cand->spmb_status ?? $cand->registration_status ?? 'Calon') }}
                        </span>
                    </div>
                    @if(!$isEnrolled)
                        <button type="button" @click="enrollCandId = {{ $cand->id }}; enrollName = @js($cand->candidate_name ?? $cand->full_name ?? $cand->name); enrollModal = true;"
                                class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">
                            Masukkan ke Buku Induk Siswa
                        </button>
                    @else
                        <a href="{{ route('students.show', $cand->student_id) }}" class="w-full h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center">
                            Lihat Profil Siswa
                        </a>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada pendaftar SPMB.
                </div>
            @endforelse
        </div>

        @if($candidates->hasPages())
            <div class="pt-2">{{ $candidates->links() }}</div>
        @endif
        </div>

        <!-- ENROLL MODAL -->
        <div x-show="enrollModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="enrollModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Daftarkan Siswa: <span x-text="enrollName"></span></h3>
                <form onsubmit="submitMobileEnroll(event)" class="space-y-3">
                    <select id="m-enroll-ay" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($enrollYears as $ay)<option value="{{ $ay->id }}">{{ $ay->name }}</option>@endforeach
                    </select>
                    <select id="m-enroll-cls" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Pilih Rombel --</option>
                        @foreach($enrollClassrooms as $cls)<option value="{{ $cls->id }}">{{ $cls->name }}</option>@endforeach
                    </select>
                    <input type="text" id="m-enroll-nis" placeholder="NIS (opsional, otomatis jika kosong)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="enrollModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Daftarkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        async function syncMobileSpmb() {
            document.getElementById('global-loading-overlay')?.classList.remove('hidden');
            try {
                const res = await fetch("{{ route('spmb.candidates.sync') }}", {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
                });
                const data = await res.json();
                window.showMobileToast(data.success ? 'Berhasil' : 'Gagal', data.message || 'Sinkronisasi selesai', data.success ? 'success' : 'error');
                if (data.success) setTimeout(() => window.location.reload(), 800);
            } finally {
                document.getElementById('global-loading-overlay')?.classList.add('hidden');
            }
        }
        async function submitMobileEnroll(e) {
            e.preventDefault();
            const root = Alpine.$data(document.querySelector('[x-data]'));
            const res = await fetch(`{{ url('/spmb/pendaftar') }}/${root.enrollCandId}/enroll`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify({
                    academic_year_id: document.getElementById('m-enroll-ay').value,
                    classroom_id: document.getElementById('m-enroll-cls').value,
                    nis: document.getElementById('m-enroll-nis').value || null,
                })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                window.showMobileToast('Berhasil', data.message || 'Calon siswa resmi masuk ke Buku Induk.', 'success');
                setTimeout(() => window.location.reload(), 800);
            } else {
                window.showMobileToast('Gagal', data.message || 'Periksa isian Anda.', 'error');
            }
        }
    </script>
</x-mobile-layout>
