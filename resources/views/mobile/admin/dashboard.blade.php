@php
    $user = auth()->user();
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
@endphp

<x-mobile-layout :title="setting('app_name', 'SAANS SMP')" :subtitle="'Beranda • ' . now()->translatedFormat('d M Y')">
    <div class="p-4 space-y-4">

        @if($isAdmin)
            <!-- HERO ATTENDANCE SUMMARY CARD (ADMIN) -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20">
                <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10"></div>
                <div class="flex items-start justify-between gap-3 relative">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Kehadiran Guru & Staf</span>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-3xl font-extrabold">{{ $todayOverallPercent ?? 0 }}%</span>
                            <span class="text-xs font-semibold text-emerald-100">
                                @if(($diffPercent ?? 0) > 0)+{{ $diffPercent }}%@elseif(($diffPercent ?? 0) < 0){{ $diffPercent }}%@else 0% @endif vs kemarin
                            </span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white/15 border border-white/25 text-[10px] font-bold">
                        {{ now()->translatedFormat('d M') }}
                    </span>
                </div>

                <div class="relative w-full h-2 rounded-full bg-white/20 mt-3 overflow-hidden">
                    <div class="h-full rounded-full bg-[#9fe870] transition-all duration-500" style="width: {{ min(100, (float) ($todayOverallPercent ?? 0)) }}%"></div>
                </div>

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
            </section>
        @else
            <!-- HERO ATTENDANCE SUMMARY CARD (GURU / PEGAWAI) -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20">
                <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10"></div>
                <div class="relative">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Halo, {{ $user->name }}</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-extrabold">{{ $myReport['total_present'] ?? 0 }} Hari</span>
                        <span class="text-xs font-semibold text-emerald-100">Hadir Bulan Ini</span>
                    </div>
                </div>

                <div class="relative grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                    <div>
                        <span class="block text-[10px] text-emerald-100">Terlambat</span>
                        <span class="text-sm font-extrabold font-mono">{{ $totalLateDays ?? 0 }} hr</span>
                    </div>
                    <div>
                        <span class="block text-[10px] text-emerald-100">Izin/Cuti</span>
                        <span class="text-sm font-extrabold font-mono">{{ $totalLeavesThisMonth ?? $totalLeavesThisYear ?? 0 }} hr</span>
                    </div>
                    <div>
                        <span class="block text-[10px] text-emerald-100">Uang Hadir</span>
                        <span class="text-sm font-extrabold font-mono">Rp {{ number_format($myReport['bonus_nominal'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            <!-- ABSENSI HARI INI (MASUK & PULANG) -->
            @php
                $todayIn = $myTodayAttendance['check_in'] ?? null;
                $todayOut = $myTodayAttendance['check_out'] ?? null;
                $todayAttStatus = $myTodayAttendance['status'] ?? ($todayIn ? 'Hadir' : 'Belum Absen');
                $statusBadgeClass = match (true) {
                    in_array($todayAttStatus, ['Hadir', 'Present']) => 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400',
                    $todayAttStatus === 'Late' || str_contains(strtolower((string) $todayAttStatus), 'terlambat') => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                    in_array($todayAttStatus, ['Izin', 'Sakit', 'Cuti', 'Cuti Tahunan', 'Cuti Melahirkan']) => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                    default => 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300',
                };
            @endphp
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Absensi Hari Ini</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $statusBadgeClass }}">
                        {{ $todayAttStatus }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <i data-lucide="log-in" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold text-slate-400 dark:text-zinc-500">Absen Masuk</span>
                            <span class="block text-sm font-extrabold font-mono {{ $todayIn ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-zinc-500' }}">
                                {{ $todayIn ? $todayIn . ' WIB' : '--:--' }}
                            </span>
                        </div>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold text-slate-400 dark:text-zinc-500">Absen Pulang</span>
                            <span class="block text-sm font-extrabold font-mono {{ $todayOut ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-zinc-500' }}">
                                {{ $todayOut ? $todayOut . ' WIB' : '--:--' }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- QUICK LAUNCHER GRID (ROLE-AWARE) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h2>
                <a href="{{ route('mobile.menu') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Lihat Semua</a>
            </div>
            <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                @if($isAdmin || $isTeacher)
                    <a href="{{ route('digital-pickups.index') }}" class="relative flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="relative w-11 h-11 rounded-2xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                            <i data-lucide="car" class="w-5 h-5"></i>
                            @if($activePickupCount > 0)
                                <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">{{ $activePickupCount }}</span>
                            @endif
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Pickup</span>
                    </a>
                    <a href="{{ route('student-attendances.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                            <i data-lucide="user-check" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Absen Siswa</span>
                    </a>
                    <a href="{{ route('student-permits.index') }}" class="relative flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="relative w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i data-lucide="file-clock" class="w-5 h-5"></i>
                            @if($pendingPermitsCount > 0)
                                <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">{{ $pendingPermitsCount }}</span>
                            @endif
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Siswa</span>
                    </a>
                    <a href="{{ route('students.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                            <i data-lucide="users" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Data Siswa</span>
                    </a>
                    <a href="{{ route('rekap-rapor-mengaji.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                            <i data-lucide="book-open-text" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Mengaji</span>
                    </a>
                    <a href="{{ route('teacher-documents.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                            <i data-lucide="folder-check" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Dokumen</span>
                    </a>
                    <a href="{{ route('picket-schedules.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Jadwal Piket</span>
                    </a>
                    @if($isAdmin)
                        <a href="{{ route('leaves.index') }}" class="relative flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <span class="relative w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                                @if(($pendingLeavesCount ?? 0) > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">{{ $pendingLeavesCount }}</span>
                                @endif
                            </span>
                            <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Cuti Staf</span>
                        </a>
                    @else
                        <a href="{{ route('my-leaves.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <span class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <i data-lucide="calendar-plus" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Saya</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('attendances.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                            <i data-lucide="scan-face" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Kehadiran</span>
                    </a>
                    <a href="{{ route('my-leaves.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 flex items-center justify-center">
                            <i data-lucide="calendar-plus" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Saya</span>
                    </a>
                    <a href="{{ route('payslips.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 flex items-center justify-center">
                            <i data-lucide="wallet" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Slip Gaji</span>
                    </a>
                    <a href="{{ route('picket-schedules.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <span class="w-11 h-11 rounded-2xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 flex items-center justify-center">
                            <i data-lucide="zap" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Jadwal Piket</span>
                    </a>
                @endif
            </div>
        </section>

        @if(!$isAdmin && !empty($myPicketToday))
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

        @if($isAdmin && isset($recentLeaves) && count($recentLeaves) > 0)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Izin / Cuti Terbaru</h2>
                    <a href="{{ route('leaves.index') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Kelola</a>
                </div>
                <div class="space-y-2">
                    @foreach(collect($recentLeaves)->take(4) as $leave)
                        <a href="{{ route('leaves.index') }}" class="block p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 active:scale-[0.99] transition-transform">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->employee->name ?? 'Pegawai' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        {{ $leave->leaveType->name ?? $leave->type }} &bull; {{ optional(\Carbon\Carbon::parse($leave->start_date))->translatedFormat('d M Y') }}
                                    </p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $leave->status === 'Pending' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : ($leave->status === 'Approved' ? 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-rose-100 text-rose-600') }}">
                                    {{ $leave->status }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @elseif(!$isAdmin && isset($myRecentLeaves) && count($myRecentLeaves) > 0)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengajuan Izin Saya</h2>
                    <a href="{{ route('my-leaves.index') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Semua</a>
                </div>
                <div class="space-y-2">
                    @foreach(collect($myRecentLeaves)->take(4) as $leave)
                        <a href="{{ route('my-leaves.index') }}" class="block p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->leaveType->name ?? $leave->type }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">{{ optional(\Carbon\Carbon::parse($leave->start_date))->translatedFormat('d M Y') }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $leave->status === 'Pending' ? 'bg-amber-100 text-amber-700' : ($leave->status === 'Approved' ? 'bg-emerald-100 text-[#009846]' : 'bg-rose-100 text-rose-600') }}">
                                    {{ $leave->status }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- PENGUMUMAN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman Sekolah</h2>
                <a href="{{ route('announcements.index') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Semua</a>
            </div>
            <div class="space-y-2.5">
                @forelse($latestAnnouncements ?? collect() as $ann)
                    <a href="{{ route('announcements.show', $ann) }}" class="block p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 active:scale-[0.98] transition-transform">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $ann->title }}</span>
                            <span class="text-[9px] font-extrabold uppercase px-2 py-0.5 rounded-full {{ $ann->category === 'penting' ? 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' }} shrink-0">{{ $ann->category ?? 'Info' }}</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">{{ optional($ann->created_at)->translatedFormat('d M Y, H:i') }}</p>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada pengumuman terbaru.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-mobile-layout>
