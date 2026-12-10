@php
    $unitCode = config('app.school_unit');
    $baseEmpQuery = \App\Models\Employee::notMutatedOut()->with('employeeType:id,code,name');
    if ($unitCode) {
        $baseEmpQuery->where('unit', $unitCode);
    }
    $baseEmpList = $baseEmpQuery->get(['id', 'employee_type_id', 'position', 'status']);
    $totalPegawai = $stats['total'] ?? $baseEmpList->count();
    $totalGuru = $stats['teachers'] ?? $baseEmpList->filter(fn($e) => str_contains(strtolower($e->employeeType?->name ?? ''), 'guru') || ($e->employeeType?->code ?? '') === 'teacher' || str_contains(strtolower($e->position ?? ''), 'guru'))->count();
    $totalManajemen = $baseEmpList->filter(fn($e) => in_array($e->employeeType?->code ?? '', ['management', 'pimpinan'], true) || str_contains(strtolower($e->employeeType?->name ?? ''), 'manajemen') || str_contains(strtolower($e->employeeType?->name ?? ''), 'pimpinan'))->count();
    $totalStaf = max(0, $totalPegawai - $totalGuru - $totalManajemen);
@endphp

<x-mobile-layout :title="'Data Pegawai'" :subtitle="$totalPegawai . ' pegawai aktif'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        detailEmp: null,
        previewPhoto: null,
        openDetail(emp) {
            this.detailEmp = emp;
        },
        openPhotoPreview(url, name = 'Pegawai', meta = '') {
            if (!url) return;
            this.previewPhoto = { url, name, meta };
        }
    }">

        <!-- HERO STATS -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 grid grid-cols-4 gap-2 text-center">
            <div><span class="block text-[10px] text-emerald-100">Total</span><span class="text-base font-extrabold">{{ $totalPegawai }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Guru</span><span class="text-base font-extrabold">{{ $totalGuru }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Staf</span><span class="text-base font-extrabold">{{ $totalStaf }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Manaj.</span><span class="text-base font-extrabold">{{ $totalManajemen }}</span></div>
        </section>

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('employees.index') }}" class="space-y-2">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIY, email..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="type" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Tipe</option>
                    @foreach($employeeTypes as $et)
                        <option value="{{ $et->id }}" @selected(request('type') == $et->id)>{{ $et->name }}</option>
                    @endforeach
                </select>
                <select name="position" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Jabatan</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos }}" @selected(request('position') === $pos)>{{ $pos }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($employees as $emp)
                @php
                    $rawEmpPhoto = trim((string) ($emp->photo ?? ''));
                    $empPhotoUrl = $rawEmpPhoto !== ''
                        ? (preg_match('#^https?://#i', $rawEmpPhoto)
                            ? $rawEmpPhoto
                            : (str_contains($rawEmpPhoto, 'photos/')
                                ? '/storage/' . ltrim($rawEmpPhoto, '/')
                                : '/storage/photos/' . ltrim($rawEmpPhoto, '/')))
                        : null;
                    $empPayload = [
                        'id' => $emp->id,
                        'name' => $emp->name,
                        'photo_url' => $empPhotoUrl,
                        'niy' => $emp->niy,
                        'nik' => $emp->nik,
                        'nuptk' => $emp->nuptk,
                        'position' => $emp->position,
                        'subject_position' => $emp->subject_position,
                        'employee_type_name' => $emp->employeeType?->name ?? 'Pegawai',
                        'email' => $emp->email,
                        'phone' => $emp->phone,
                        'gender' => $emp->gender,
                        'birth_place' => $emp->birth_place,
                        'birth_date' => $emp->birth_date ? \Carbon\Carbon::parse($emp->birth_date)->translatedFormat('d M Y') : null,
                        'address' => $emp->address,
                        'status' => $emp->status ?? 'Active',
                        'zkteco_uid' => $emp->zkteco_uid,
                        'join_date' => $emp->join_date ? \Carbon\Carbon::parse($emp->join_date)->translatedFormat('d M Y') : null,
                    ];
                @endphp
                <div @click='openDetail(@json($empPayload))'
                     role="button"
                     tabindex="0"
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2 cursor-pointer active:scale-[0.99] transition-transform">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($empPhotoUrl)
                                <button type="button"
                                        @click.stop="openPhotoPreview(@js($empPhotoUrl), @js($emp->name), @js(($emp->position ?? '-') . ' • NIY ' . ($emp->niy ?? '-')))"
                                        class="shrink-0 rounded-2xl overflow-hidden border border-slate-200/70 dark:border-zinc-800 focus:outline-none active:scale-95 transition-transform"
                                        title="Lihat foto profil">
                                    <img src="{{ $empPhotoUrl }}" alt="{{ $emp->name }}" class="w-10 h-10 object-cover">
                                </button>
                            @else
                                <div class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($emp->raw_name ?? $emp->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $emp->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $emp->position ?? '-' }} &bull; NIY {{ $emp->niy ?? '-' }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 shrink-0">
                            {{ $emp->employeeType?->name ?? 'Pegawai' }}
                        </span>
                    </div>
                    @if($emp->phone || $emp->email)
                        <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-zinc-800">
                            <span class="truncate">{{ $emp->email ?? '-' }}</span>
                            @if($emp->phone)
                                <a href="tel:{{ $emp->phone }}" @click.stop class="font-bold text-[#009846] shrink-0">{{ $emp->phone }}</a>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Tidak ada data pegawai.
                </div>
            @endforelse
        </div>

        @if($employees->hasPages())
            <div class="pt-2">{{ $employees->links() }}</div>
        @endif
        </div>

        <!-- BOTTOM SHEET DETAIL PEGAWAI -->
        <template x-teleport="body">
            <div x-show="detailEmp" x-cloak @keydown.escape.window="if (!previewPhoto) detailEmp = null"
                 class="fixed inset-0 z-[90] flex items-end justify-center">
                <div @click="detailEmp = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[88vh] overflow-y-auto space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="detailEmp && detailEmp.photo_url">
                                <button type="button"
                                        @click="openPhotoPreview(detailEmp.photo_url, detailEmp.name, (detailEmp.position || '-') + ' • NIY ' + (detailEmp.niy || '-'))"
                                        class="shrink-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700 focus:outline-none"
                                        title="Perbesar foto">
                                    <img :src="detailEmp.photo_url" :alt="detailEmp.name" class="w-14 h-14 object-cover">
                                </button>
                            </template>
                            <template x-if="detailEmp && !detailEmp.photo_url">
                                <div class="w-14 h-14 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-lg flex items-center justify-center shrink-0"
                                     x-text="(detailEmp.name || 'PG').substring(0, 2).toUpperCase()"></div>
                            </template>
                            <div class="min-w-0">
                                <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold uppercase"
                                      x-text="detailEmp?.employee_type_name || 'Pegawai'"></span>
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mt-1 truncate" x-text="detailEmp?.name"></h3>
                                <p class="text-xs text-slate-500 dark:text-zinc-400 truncate" x-text="detailEmp?.position || detailEmp?.subject_position || '-'"></p>
                            </div>
                        </div>
                        <button type="button" @click="detailEmp = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                        <div class="flex justify-between gap-2"><span class="text-slate-400">NIY</span><span class="font-mono font-semibold" x-text="detailEmp?.niy || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">NIK / NUPTK</span><span class="font-mono font-semibold" x-text="detailEmp?.nik || detailEmp?.nuptk || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">Email</span><span class="font-semibold truncate" x-text="detailEmp?.email || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">No. HP / WA</span><span class="font-mono" x-text="detailEmp?.phone || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">PIN Absen</span><span class="font-mono font-bold text-[#009846]" x-text="detailEmp?.zkteco_uid || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">Jenis Kelamin</span><span class="font-semibold" x-text="detailEmp?.gender === 'Male' ? 'Laki-laki' : (detailEmp?.gender === 'Female' ? 'Perempuan' : '-')"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">Tempat, Tgl Lahir</span><span class="font-semibold text-right" x-text="(detailEmp?.birth_place || '-') + ', ' + (detailEmp?.birth_date || '-')"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">Bergabung</span><span class="font-semibold" x-text="detailEmp?.join_date || '-'"></span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-400">Status</span><span class="font-bold" x-text="detailEmp?.status || 'Active'"></span></div>
                        <div class="pt-1 border-t border-slate-200/70 dark:border-zinc-800">
                            <span class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Alamat</span>
                            <p class="text-xs text-slate-700 dark:text-zinc-200" x-text="detailEmp?.address || '-'"></p>
                        </div>
                    </div>

                    <template x-if="detailEmp && detailEmp.phone">
                        <a :href="'tel:' + detailEmp.phone"
                           class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>Hubungi Pegawai</span>
                        </a>
                    </template>
                </div>
            </div>
        </template>

        <!-- POPUP PREVIEW FOTO PROFIL PEGAWAI (LIGHTBOX) -->
        <template x-teleport="body">
            <div x-show="previewPhoto" x-cloak @keydown.escape.window="previewPhoto = null"
                 class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs"
                 @click.self="previewPhoto = null">
                <div class="relative w-full max-w-sm bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden shadow-2xl">
                    <button type="button" @click="previewPhoto = null"
                            class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-black/60 text-white flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                    <img :src="previewPhoto?.url" :alt="previewPhoto?.name" class="w-full max-h-[70vh] object-contain bg-black">
                    <div class="p-4 bg-zinc-900 text-white">
                        <p class="text-sm font-extrabold truncate" x-text="previewPhoto?.name"></p>
                        <p class="text-[11px] text-zinc-400 truncate mt-0.5" x-text="previewPhoto?.meta"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
