@php
    $user = auth()->user();
    $emp = $myEmployee ?? null;
    $isTeacher = $user && ($user->isTeacher() || $user->isActiveHomeroomTeacher() || $user->isGpqTeacher());
    $activePickupCount = \Illuminate\Support\Facades\Cache::remember('active_pickups_smp', 10, function() {
        try {
            return \App\Models\DigitalPickup::where('unit', 'smp')->whereDate('pickup_date', today())->whereIn('status', ['pending', 'called'])->count();
        } catch (\Throwable $e) { return 0; }
    });
    $pendingPermitsCount = 0;
    try {
        $pendingPermitsCount = \App\Models\StudentPermit::where('status', 'pending')->count();
    } catch (\Throwable $e) {}

    $empPhotoUrl = $emp?->photo_url;
    $displayName = trim((string) preg_replace('/\s*,?\s*\bSans\.?$/i', '', (string) ($emp?->name ?? $user->name))) ?: ($emp?->raw_name ?? $user->name);
    $initials = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: strtoupper(substr($user->name, 0, 2));
    $positionLabel = $emp?->position ?: ($emp?->employeeType?->name ?? $user->getRoleDisplayName());
    $unitLabel = strtoupper((string) config('app.school_unit', 'smp'));
    $heroSubLine = $emp ? ('NIY ' . ($emp->niy ?: ($emp->nip ?: ($emp->nuptk ?: '-')))) : $unitLabel;

    $todayIn = $myTodayAttendance['check_in'] ?? null;
    $todayOut = $myTodayAttendance['check_out'] ?? null;
    $rawTodayStatus = (string) ($myTodayAttendance['status'] ?? ($todayIn ? 'Hadir' : 'Off'));
    $todayAttStatus = in_array(strtolower(trim($rawTodayStatus)), ['alfa', 'alpha'], true) ? 'Alpa' : $rawTodayStatus;
    $todayStatusLower = strtolower(trim($todayAttStatus));
    $todayStatusColor = match (true) {
        in_array($todayStatusLower, ['alpa', 'alfa', 'alpha', 'absent'], true) => 'text-rose-600 dark:text-rose-400',
        in_array($todayStatusLower, ['terlambat'], true) => 'text-amber-600 dark:text-amber-400',
        in_array($todayStatusLower, ['izin', 'sakit', 'cuti', 'cuti/izin', 'cuti tahunan', 'cuti melahirkan', 'leave', 'sick', 'permit'], true) => 'text-sky-600 dark:text-sky-400',
        in_array($todayStatusLower, ['off', 'libur', 'belum absen', ''], true) => 'text-slate-500 dark:text-zinc-400',
        default => 'text-[#009846] dark:text-emerald-400',
    };
    $todayShiftName = $myTodayAttendance['shift_name'] ?? null;
    $todayShiftStart = $myTodayAttendance['shift_start'] ?? null;
    $todayShiftEnd = $myTodayAttendance['shift_end'] ?? null;
    $todayIsOff = !empty($myTodayAttendance['is_off']);

    $heroCutoffVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
    $heroNow = now('Asia/Jakarta');
    $heroTodayStr = $heroNow->format('Y-m-d');
    $heroMonth = $heroNow->day > $heroCutoffVal
        ? $heroNow->copy()->startOfMonth()->addMonth()
        : $heroNow->copy()->startOfMonth();
    $heroCutOffStart = $heroMonth->copy()->subMonthNoOverflow()->setDay($heroCutoffVal + 1)->format('Y-m-d');
    $heroEffectiveEnd = min($heroMonth->copy()->setDay($heroCutoffVal)->format('Y-m-d'), $heroTodayStr);

    $heroDetails = collect($myReport['daily_details'] ?? [])
        ->filter(fn ($det, $dDate) => (string) $dDate >= $heroCutOffStart && (string) $dDate <= $heroEffectiveEnd);
    if ($heroDetails->isNotEmpty()) {
        $heroHadir = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['hadir', 'present', 'reward libur'], true) || !empty($det['is_reward']);
        })->count();
        $heroTerlambat = $heroDetails->filter(fn ($det) => !empty($det['is_late']))->count();
        $heroIzin = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['cuti/izin', 'izin', 'sakit', 'cuti', 'cuti tahunan', 'cuti melahirkan', 'leave', 'sick', 'permit'], true);
        })->count();
        $heroAlpa = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['alpa', 'alfa', 'alpha', 'absent'], true);
        })->count();
        $heroBonusFromDet = (float) $heroDetails->sum(fn ($det) => (float) ($det['calculated_bonus'] ?? ($det['bonus_nominal'] ?? 0)));
        $heroBonus = $heroBonusFromDet > 0 ? $heroBonusFromDet : (float) ($myReport['bonus_nominal'] ?? 0);
    } else {
        $heroHadir = (int) ($myReport['total_present'] ?? 0);
        $heroTerlambat = (int) ($totalLateDays ?? 0);
        $heroIzin = (int) ($totalLeavesThisMonth ?? 0);
        $heroAlpa = 0;
        $heroBonus = (float) ($myReport['bonus_nominal'] ?? 0);
    }

    $todayLogsList = collect();
    $todayInSource = strtoupper((string) ($myTodayAttendance['check_in_source'] ?? 'MESIN'));
    $todayOutSource = strtoupper((string) ($myTodayAttendance['check_out_source'] ?? 'MESIN'));
    if ($todayIn) {
        $todayLogsList->push(['time' => $todayIn, 'label' => $todayInSource === 'APP' ? 'Check-In Aplikasi' : 'Tap Masuk Mesin', 'type' => $todayInSource]);
    }
    if ($todayOut) {
        $todayLogsList->push(['time' => $todayOut, 'label' => $todayOutSource === 'APP' ? 'Check-Out Aplikasi' : 'Tap Pulang Mesin', 'type' => $todayOutSource]);
    }
@endphp

<x-mobile-layout :title="'Beranda'" :subtitle="$positionLabel">
    <div class="p-4 space-y-4">

        <!-- HERO GREETING & LIVE CLOCK CARD -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20"
                 x-data="{
                     clock: '{{ now('Asia/Jakarta')->format('H:i:s') }}',
                     init() {
                         setInterval(() => {
                             const now = new Date();
                             this.clock = now.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
                         }, 1000);
                     }
                 }">
            <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-10 -left-8 w-28 h-28 rounded-full bg-black/10"></div>

            <div class="relative flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-2xl overflow-hidden bg-white/15 ring-2 ring-white/25 flex items-center justify-center shrink-0">
                        @if($empPhotoUrl)
                            <img src="{{ $empPhotoUrl }}" alt="{{ $displayName }}"
                                 data-photo-popup data-photo-name="{{ $displayName }}" data-photo-meta="{{ $positionLabel }}"
                                 class="w-full h-full object-cover cursor-pointer"
                                 onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');">
                            <span class="hidden text-sm font-extrabold text-white tracking-wide">{{ $initials }}</span>
                        @else
                            <span class="text-sm font-extrabold text-white tracking-wide">{{ $initials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-extrabold leading-tight truncate">{{ $displayName }}</h2>
                        <p class="text-[11px] text-emerald-50/95 font-medium mt-0.5 truncate">{{ $positionLabel }}</p>
                        <p class="text-[10px] text-emerald-100/90 font-semibold uppercase tracking-wide mt-0.5 truncate">{{ $heroSubLine }}</p>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-xl font-extrabold font-mono tracking-tight" x-text="clock"></div>
                    <div class="text-[10px] text-emerald-100 font-semibold">WIB &bull; {{ now('Asia/Jakarta')->translatedFormat('d M') }}</div>
                </div>
            </div>

            @if($emp)
                <div class="relative mt-4 pt-3 border-t border-white/15 flex items-center justify-between text-[11px] gap-2">
                    <div class="flex items-center gap-1.5 text-emerald-50 shrink-0">
                        <i data-lucide="calendar-clock" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Shift Hari Ini</span>
                    </div>
                    @if($todayShiftName && !$todayIsOff)
                        <span class="font-bold text-white truncate">
                            {{ $todayShiftName }}@if($todayShiftStart && $todayShiftEnd) ({{ $todayShiftStart }}–{{ $todayShiftEnd }})@endif
                        </span>
                    @elseif($todayIsOff)
                        <span class="font-bold text-emerald-100 truncate">{{ $todayShiftName ?: 'Hari Libur' }} (Libur)</span>
                    @elseif(!empty($myPicketToday))
                        <span class="font-bold text-white truncate">Piket: {{ $myPicketToday->picketArea?->name ?? 'Area Sekolah' }}</span>
                    @else
                        <span class="text-emerald-100/80">Belum terjadwal</span>
                    @endif
                </div>
            @elseif($isAdmin)
                <div class="relative grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                    <a href="{{ route('students.index') }}" class="block active:opacity-80">
                        <span class="block text-[10px] text-emerald-100">Siswa Aktif</span>
                        <span class="text-base font-extrabold font-mono">{{ $studentCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('employees.index') }}" class="block active:opacity-80">
                        <span class="block text-[10px] text-emerald-100">Pegawai</span>
                        <span class="text-base font-extrabold font-mono">{{ $employeeCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('classrooms.index') }}" class="block active:opacity-80">
                        <span class="block text-[10px] text-emerald-100">Rombel</span>
                        <span class="text-base font-extrabold font-mono">{{ $classroomCount ?? 0 }}</span>
                    </a>
                </div>
            @endif
        </section>

        @include('partials.mobile-pwa-card', ['pwaFallbackName' => 'SAANS SMP'])

        @if($emp)
            <!-- PRESENSI HARIAN CARD -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Presensi Harian</h3>
                    @if($todayIn && $todayOut)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold shrink-0">
                            <i data-lucide="check-check" class="w-3 h-3"></i> Lengkap
                        </span>
                    @elseif($todayIn)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[10px] font-extrabold shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Bertugas
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] font-extrabold shrink-0">
                            <i data-lucide="scan-face" class="w-3 h-3"></i> Mode Mesin
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-3 gap-2.5">
                    <div class="rounded-2xl p-3 text-center border {{ $todayIn ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800' }}">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Masuk</span>
                        <span class="text-base font-extrabold font-mono {{ $todayIn ? 'text-slate-900 dark:text-white' : 'text-slate-400' }} mt-1 block">{{ $todayIn ?: '-' }}</span>
                    </div>
                    <div class="rounded-2xl p-3 text-center border {{ $todayOut ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800' }}">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Pulang</span>
                        <span class="text-base font-extrabold font-mono {{ $todayOut ? 'text-slate-900 dark:text-white' : 'text-slate-400' }} mt-1 block">{{ $todayOut ?: '-' }}</span>
                    </div>
                    <div class="rounded-2xl p-3 text-center border bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Status</span>
                        <span class="text-xs font-extrabold {{ $todayStatusColor }} mt-1.5 block truncate">{{ $todayAttStatus ?: 'Belum Absen' }}</span>
                    </div>
                </div>

                @include('partials.employee-app-attendance-card', ['variant' => 'mobile'])

                @if(!empty($myReport))
                    <a href="{{ route('attendances.index') }}" class="block pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-2.5 active:opacity-85 transition-opacity">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-slate-500 dark:text-zinc-400">Estimasi Uang Hadir</span>
                            <span class="font-extrabold font-mono text-xs text-[#009846] dark:text-emerald-400">Rp {{ number_format($heroBonus, 0, ',', '.') }}</span>
                        </div>
                        <div id="beranda-hero-stats" class="grid grid-cols-4 gap-2 text-center pt-0.5">
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Hadir</span>
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $heroHadir }} Hr</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Terlambat</span>
                                <span class="text-xs font-extrabold text-amber-600 dark:text-amber-400">{{ $heroTerlambat }} Kali</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Izin</span>
                                <span class="text-xs font-extrabold text-sky-600 dark:text-sky-400">{{ $heroIzin }} Hr</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Alpa</span>
                                <span class="text-xs font-extrabold text-rose-600 dark:text-rose-400">{{ $heroAlpa }} Hr</span>
                            </div>
                        </div>
                    </a>
                @endif
            </section>
        @endif

        <!-- QUICK SHORTCUTS (MAX 4, TANPA LIHAT SEMUA) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h3>
            </div>

            <div class="grid grid-cols-4 gap-2">
                @if($isAdmin || $isTeacher)
                    <a href="{{ route('digital-pickups.index') }}" class="relative bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="relative w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                            <i data-lucide="car" class="w-4 h-4"></i>
                            @if($activePickupCount > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">{{ $activePickupCount }}</span>
                            @endif
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Pickup</span>
                    </a>
                    <a href="{{ route('student-attendances.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                            <i data-lucide="user-check" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Absen Siswa</span>
                    </a>
                    <a href="{{ route('student-permits.index') }}" class="relative bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="relative w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i data-lucide="file-clock" class="w-4 h-4"></i>
                            @if($pendingPermitsCount > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">{{ $pendingPermitsCount }}</span>
                            @endif
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Siswa</span>
                    </a>
                    <a href="{{ route('students.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Data Siswa</span>
                    </a>
                @else
                    <a href="{{ route('my-leaves.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                            <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Ajukan Izin</span>
                    </a>
                    <a href="{{ route('attendances.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Presensi</span>
                    </a>
                    <a href="{{ route('payslips.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <i data-lucide="wallet" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Slip Gaji</span>
                    </a>
                    <a href="{{ route('my-documents.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i data-lucide="folder-open" class="w-4 h-4"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Dokumen</span>
                    </a>
                @endif
            </div>
        </section>

        <!-- PER-CATEGORY MENUS (MAX 4 PER KATEGORI + LIHAT SEMUA JIKA > 4) -->
        @include('mobile.partials.all-menus-groups', ['collapsible' => true])

        @if(!empty($myPicketToday))
            <section class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50 rounded-3xl p-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-alert" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-amber-900 dark:text-amber-200">Anda Piket Hari Ini</p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 truncate">{{ $myPicketToday->picketArea?->name ?? 'Area Sekolah' }}</p>
                    </div>
                </div>
                <a href="{{ route('picket-schedules.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-500 text-white text-[11px] font-bold shrink-0">Detail</a>
            </section>
        @endif

        <!-- PENGUMUMAN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman Sekolah</h2>
                <a href="{{ route('announcements.index') }}" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    <span>Semua</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
            <div class="space-y-2.5">
                @forelse($latestAnnouncements ?? collect() as $ann)
                    @include('mobile.partials.announcement-card', ['ann' => $ann, 'compact' => true])
                @empty
                    <div class="py-5 text-center space-y-1.5">
                        <span class="w-10 h-10 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                            <i data-lucide="megaphone" class="w-4 h-4"></i>
                        </span>
                        <p class="text-xs text-slate-400 dark:text-zinc-500">Belum ada pengumuman terbaru.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <!-- TODAY TIMELINE LOGS -->
        @if($emp || !$isAdmin)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Aktivitas Hari Ini</h3>
                    <span class="text-[10px] font-bold text-[#009846] dark:text-emerald-400">{{ $todayLogsList->count() }} Log</span>
                </div>

                @forelse($todayLogsList as $tLog)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400">
                                <i data-lucide="fingerprint" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold font-mono text-slate-900 dark:text-white">{{ $tLog['time'] }} WIB</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $tLog['label'] }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">{{ $tLog['type'] }}</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400 dark:text-zinc-500">
                        Belum ada tap mesin absensi hari ini.
                    </div>
                @endforelse
            </section>
        @else
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Aktivitas Hari Ini</h3>
                    <span class="text-[10px] font-bold text-[#009846] dark:text-emerald-400">{{ collect($activityLogs ?? [])->count() }} Log</span>
                </div>

                @forelse(collect($activityLogs ?? [])->take(5) as $act)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-[#009846]/12 text-[#009846] dark:text-emerald-400">
                                <i data-lucide="{{ $act['icon'] ?? 'activity' }}" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $act['title'] ?? 'Aktivitas' }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $act['description'] ?? '-' }}</p>
                            </div>
                        </div>
                        @if(!empty($act['time']))
                            <span class="text-[10px] font-mono font-bold text-slate-400 shrink-0">{{ \Carbon\Carbon::parse($act['time'])->format('H:i') }}</span>
                        @endif
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400 dark:text-zinc-500">
                        Belum ada aktivitas tercatat hari ini.
                    </div>
                @endforelse
            </section>
        @endif
    </div>
</x-mobile-layout>
