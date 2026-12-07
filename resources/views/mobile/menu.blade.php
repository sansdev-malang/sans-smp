@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $isSuperAdmin = $user && ($user->hasRole('super_admin') || $user->role === 'superadmin');
    $isExecutive = $user && $user->isExecutive();
    $empId = $user?->employee_id;
    $showPicketMenu = $isAdmin || ($empId && \Illuminate\Support\Facades\Cache::remember('user_has_picket_' . $empId, 300, function() use ($empId) {
        return \App\Models\PicketSchedule::where('employee_id', $empId)->exists();
    }));
    $canAccessRapor = $isSuperAdmin || $isExecutive || ($user?->canAccessRapor() ?? false);
    $canAccessMengaji = $isSuperAdmin || $isExecutive || ($user?->canAccessRaporMengaji() ?? false);
    $canAccessCbt = $user?->canAccessCbt();
    $isTeacher = $user?->isTeacher() ?? false;

    $groups = [];

    if ($isAdmin) {
        $groups['Akademik & Rapor'] = array_values(array_filter([
            ['route' => 'promotions.index', 'icon' => 'trending-up', 'label' => 'Kenaikan', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
            ['route' => 'student-reports.index', 'icon' => 'bar-chart-3', 'label' => 'Rekap Rombel', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
            $canAccessRapor ? ['route' => 'report-cards.index', 'icon' => 'award', 'label' => 'E-Rapor SSO', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600', 'external' => true] : null,
            $canAccessMengaji ? ['route' => 'rekap-rapor-mengaji.index', 'icon' => 'book-open', 'label' => 'Rapor Mengaji', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]'] : null,
            $canAccessCbt ? ['route' => 'cbt.launcher', 'icon' => 'monitor-check', 'label' => 'CBT', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600', 'external' => true] : null,
        ]));

        $groups['Manajemen Siswa'] = [
            ['route' => 'spmb.candidates.index', 'icon' => 'user-plus', 'label' => 'SPMB', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
            ['route' => 'students.index', 'icon' => 'users', 'label' => 'Data Siswa', 'color' => 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'],
            ['route' => 'student-attendances.index', 'icon' => 'user-check', 'label' => 'Absen Siswa', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'],
            ['route' => 'student-permits.index', 'icon' => 'file-clock', 'label' => 'Izin Siswa', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
            ['route' => 'digital-pickups.index', 'icon' => 'car', 'label' => 'Pickup', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]'],
            ['route' => 'parent-announcements.index', 'icon' => 'megaphone', 'label' => 'Info Wali', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
            ['route' => 'alumni.index', 'icon' => 'graduation-cap', 'label' => 'Alumni', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600'],
            ['route' => 'student-archives.index', 'icon' => 'folder-archive', 'label' => 'Arsip Siswa', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
        ];

        $groups['Guru & Master'] = array_values(array_filter([
            ['route' => 'homeroom-assignments.index', 'icon' => 'user-cog', 'label' => 'Wali Kelas', 'color' => 'bg-[#009846]/12 text-[#009846]'],
            ['route' => 'teachers.index', 'icon' => 'graduation-cap', 'label' => 'Data Guru', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
            ['route' => 'teacher-documents.index', 'icon' => 'files', 'label' => 'Berkas Guru', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
            ['route' => 'picket-schedules.admin', 'icon' => 'zap', 'label' => 'Kelola Piket', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
            !$isExecutive ? ['route' => 'academic-years.index', 'icon' => 'calendar-range', 'label' => 'Tahun Ajar', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
            !$isExecutive ? ['route' => 'class-levels.index', 'icon' => 'list-ordered', 'label' => 'Tingkat', 'color' => 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600'] : null,
            ['route' => 'classrooms.index', 'icon' => 'layout-grid', 'label' => 'Rombel', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700'],
        ]));

        $groups['Kepegawaian & Layanan'] = array_values(array_filter([
            ['route' => 'employees.index', 'icon' => 'users', 'label' => 'Pegawai', 'color' => 'bg-[#009846]/12 text-[#009846]'],
            ['route' => 'employees.documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600'],
            ['route' => 'attendances.index', 'icon' => 'scan-face', 'label' => 'Kehadiran', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'],
            ['route' => 'leaves.index', 'icon' => 'clipboard-check', 'label' => 'Izin & Cuti', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
            ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
            ['route' => 'bonus-reports.index', 'icon' => 'award', 'label' => 'Uang Hadir', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700'],
            ['route' => 'attendance-percentage-reports.index', 'icon' => 'pie-chart', 'label' => 'Persentase', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
            ['route' => 'guest-books.index', 'icon' => 'book-user', 'label' => 'Buku Tamu', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600'],
            ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-orange-50 dark:bg-orange-950/50 text-orange-600'],
            !$isExecutive ? ['route' => 'employee-types.index', 'icon' => 'briefcase', 'label' => 'Tipe Pegawai', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
            !$isExecutive ? ['route' => 'leave-types.index', 'icon' => 'tags', 'label' => 'Tipe Izin', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
        ]));
    } elseif ($user && ($isTeacher || $canAccessMengaji)) {
        $groups['Pembelajaran'] = array_values(array_filter([
            ['route' => 'student-attendances.index', 'icon' => 'user-check', 'label' => 'Absen Siswa', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'],
            ['route' => 'student-permits.index', 'icon' => 'file-clock', 'label' => 'Izin Siswa', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
            ['route' => 'digital-pickups.index', 'icon' => 'car', 'label' => 'Pickup', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]'],
            ['route' => 'teacher-documents.index', 'icon' => 'files', 'label' => 'Berkas Guru', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            $canAccessRapor ? ['route' => 'report-cards.index', 'icon' => 'award', 'label' => 'E-Rapor SSO', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600', 'external' => true] : null,
            $canAccessMengaji ? ['route' => 'rekap-rapor-mengaji.index', 'icon' => 'book-open', 'label' => 'Rapor Mengaji', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'] : null,
            $canAccessCbt ? ['route' => 'cbt.launcher', 'icon' => 'monitor-check', 'label' => 'CBT', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600', 'external' => true] : null,
        ]));
    }

    if ($empId || !$isAdmin) {
        $groups['Akses Pribadi Saya'] = array_values(array_filter([
            !$isAdmin ? ['route' => 'attendances.index', 'icon' => 'scan-face', 'label' => 'Presensi', 'color' => 'bg-[#009846]/12 text-[#009846]'] : null,
            $empId ? ['route' => 'my-leaves.index', 'icon' => 'calendar-plus', 'label' => 'Izin Saya', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'] : null,
            !$isAdmin ? ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'] : null,
            $showPicketMenu ? ['route' => 'picket-schedules.index', 'icon' => 'zap', 'label' => 'Piket Saya', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'] : null,
            !$isAdmin ? ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'] : null,
            $empId ? ['route' => 'my-documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen Pegawai', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600'] : null,
            $empId ? ['route' => 'my-employee-profile.edit', 'icon' => 'id-card', 'label' => 'Profil Pegawai', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
        ]));
    }

    if ($isSuperAdmin) {
        $groups['Pengaturan Sistem'] = [
            ['route' => 'users.index', 'icon' => 'user-cog', 'label' => 'Users', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'settings', 'icon' => 'settings', 'label' => 'Setting App', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'zkteco-devices.index', 'icon' => 'cpu', 'label' => 'Mesin Absen', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'system-logs.index', 'icon' => 'terminal', 'label' => 'Log Sistem', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
        ];
    }
@endphp

<x-mobile-layout :title="'Semua Menu'" :subtitle="$user->name">
    <div class="p-4 space-y-4">
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#009846] to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $user->name }}</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $user->email }}</p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                        {{ $user->getRoleDisplayName() }}
                    </span>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="h-9 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center shrink-0">Akun</a>
        </section>

        {{-- Sementara dinonaktifkan atas permintaan admin
        @if($user && $user->canAccessPortalPimpinan())
            <a href="{{ route('sso-hrd') }}" target="_blank" class="flex items-center justify-between px-4 py-3.5 rounded-3xl bg-gradient-to-r from-[#009846] to-teal-600 text-white shadow-sm active:scale-[0.99] transition-transform">
                <span class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-2xl bg-white/15 flex items-center justify-center"><i data-lucide="shield-check" class="w-5 h-5"></i></span>
                    <span>
                        <span class="block text-xs font-extrabold">Portal Pimpinan (HRD)</span>
                        <span class="block text-[10px] text-emerald-100">Login SSO ke SAANS HRD</span>
                    </span>
                </span>
                <i data-lucide="external-link" class="w-4 h-4 opacity-80"></i>
            </a>
        @endif
        --}}

        @foreach($groups as $groupTitle => $items)
            @if(!empty($items))
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                    <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-500">{{ $groupTitle }}</h3>
                    <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                        @foreach($items as $item)
                            <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                               @if(!empty($item['external'])) target="_blank" @endif
                               class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                                <span class="w-11 h-11 rounded-2xl flex items-center justify-center {{ $item['color'] }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                                </span>
                                <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <button type="button" data-pwa-install-trigger onclick="window.saansShowInstallSheet?.()" class="hidden w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="smartphone" class="w-4 h-4"></i><span>Pasang Aplikasi di HP</span></span>
                <i data-lucide="chevron-right" class="w-4 h-4 opacity-70"></i>
            </button>
            <a href="{{ route('ui-mode.switch', 'desktop') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="monitor" class="w-4 h-4 text-[#009846]"></i><span>Buka Tampilan Desktop Penuh</span></span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 active:bg-rose-50/40">
                    <span class="flex items-center gap-3"><i data-lucide="log-out" class="w-4 h-4"></i><span>Keluar Aplikasi</span></span>
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </form>
        </section>
    </div>
</x-mobile-layout>
