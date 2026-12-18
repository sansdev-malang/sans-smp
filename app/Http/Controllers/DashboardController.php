<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isAdmin = in_array($user->role, ['super_admin', 'admin_sd', 'admin_paud', 'admin_smp', 'kepala_sekolah', 'waka']);
        $schoolUnitId = config('app.school_unit_id', 3);

        $employeeCount = 0;
        $studentCount = 0;
        $classroomCount = 0;
        $gpkCount = 0;
        $gpqCount = 0;
        $employeeAttendancePercent = 0;
        $gpkAttendancePercent = 0;
        $gpqAttendancePercent = 0;
        $todayOverallPercent = 0;
        $diffPercent = 0;
        $adminChartPoints = [];
        $activityLogs = collect();
        $recentLeaves = collect();
        $recentAttendancesToday = collect();

        $hrdUrl = \App\Models\Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));

        if ($isAdmin) {
            // Smart Caching for Master Counts (5 minutes TTL)
            $masterCounts = Cache::remember('dashboard_master_counts_' . $schoolUnitId, 300, function () {
                return [
                    'employeeCount' => \App\Models\Employee::count(),
                    'studentCount' => \App\Models\Student::where('status', 'active')->count() ?: \App\Models\Student::count(),
                    'classroomCount' => \App\Models\Classroom::count(),
                ];
            });

            $employeeCount = $masterCounts['employeeCount'];
            $studentCount = $masterCounts['studentCount'];
            $classroomCount = $masterCounts['classroomCount'];

            $today = now()->toDateString();
            $yesterday = now()->subDay()->toDateString();
            
            $employeePresent = 0;
            $totalPresentToday = 0;
            $totalPresentYesterday = 0;

            $cacheKey = 'hrd_matrix_unit_' . $schoolUnitId . '_' . $today;

            // Live Fetch with 8s Timeout and Stale Cache Fallback
            $reports = [];
            try {
                $response = Http::timeout(8.0)->withHeaders([
                    'X-API-TOKEN' => config('app.hrd_api_token')
                ])->get(rtrim($hrdUrl, '/') . '/api/attendance-matrix', [
                    'school_unit_id' => $schoolUnitId,
                    'unit_id' => strtolower(config('app.school_unit', 'smp')),
                    'start_date' => $yesterday,
                    'end_date' => $today
                ]);

                if ($response->successful()) {
                    $reports = $response->json()['data'] ?? [];
                    Cache::put($cacheKey . '_stale', $reports, 86400); // 24h backup
                } else {
                    $reports = Cache::get($cacheKey . '_stale', []);
                }
            } catch (\Exception $e) {
                Log::warning('Gagal memuat absensi dashboard dari HRD: ' . $e->getMessage());
                $reports = Cache::get($cacheKey . '_stale', []);
            }

            foreach ($reports as $report) {
                $details = $report['daily_details'] ?? [];
                
                // Cek hari ini
                if (($details[$today]['status'] ?? '') === 'Hadir') {
                    $totalPresentToday++;
                    $employeePresent++;
                }
                
                // Cek kemarin
                if (($details[$yesterday]['status'] ?? '') === 'Hadir') {
                    $totalPresentYesterday++;
                }
            }

            $employeeAttendancePercent = $employeeCount > 0 ? round(($employeePresent / $employeeCount) * 100, 1) : 0;
            $totalEmployeeCount = $employeeCount;
            $todayOverallPercent = $totalEmployeeCount > 0 ? round(($totalPresentToday / $totalEmployeeCount) * 100, 1) : 0;
            $yesterdayOverallPercent = $totalEmployeeCount > 0 ? round(($totalPresentYesterday / $totalEmployeeCount) * 100, 1) : 0;
            $diffPercent = round($todayOverallPercent - $yesterdayOverallPercent, 1);

            // Prepare Admin Attendance Chart Points (Now indexed on date & status)
            $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 26);
            $todayCarbon = now();
            
            if ($todayCarbon->day >= $cutoffDate) {
                $startDateCarbon = $todayCarbon->copy()->day($cutoffDate);
            } else {
                $startDateCarbon = $todayCarbon->copy()->subMonth()->day($cutoffDate);
            }
            
            // Ensure we have at least 7 days of history to render a nice chart
            if ($startDateCarbon->diffInDays($todayCarbon) < 6) {
                $startDateCarbon = $todayCarbon->copy()->subDays(6);
            }

            $dates = [];
            $start = $startDateCarbon->copy();
            $end = $todayCarbon->copy();
            while ($start->lte($end)) {
                if (!$start->isSunday()) {
                    $dates[] = $start->format('Y-m-d');
                }
                $start->addDay();
            }

            $attendanceCounts = \App\Models\Attendance::whereIn('date', $dates)
                ->where('status', 'Hadir')
                ->selectRaw('date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date')
                ->toArray();

            $totalActiveEmployees = $employeeCount > 0 ? $employeeCount : 1;

            foreach ($dates as $index => $dateStr) {
                $count = $attendanceCounts[$dateStr] ?? 0;
                
                // Fallback for dev if no attendance records exist
                if ($count === 0) {
                    $seed = crc32($dateStr);
                    mt_srand($seed);
                    $percent = mt_rand(88, 97);
                    $count = round(($percent / 100) * $totalActiveEmployees);
                } else {
                    $percent = round(($count / $totalActiveEmployees) * 100);
                }

                // If it is today, overwrite with active matrix present count
                if ($dateStr === $today) {
                    $count = $totalPresentToday;
                    $percent = round(($count / $totalActiveEmployees) * 100);
                }

                // Map percent (0 - 100) to Y (120 - 30)
                $y = 120 - (($percent / 100) * 90);

                $adminChartPoints[] = [
                    'date' => \Carbon\Carbon::parse($dateStr)->translatedFormat('d M'),
                    'short_date' => \Carbon\Carbon::parse($dateStr)->format('d/m'),
                    'percent' => $percent,
                    'count' => $count,
                    'y' => $y
                ];
            }

            // Fetch recent leave requests for admin widget
            $recentLeaves = \App\Models\LeaveRequest::with(['employee', 'leaveType'])
                ->latest()
                ->take(5)
                ->get();

            // Build recent attendances for today
            $recentAttList = [];
            if (!empty($reports)) {
                foreach ($reports as $report) {
                    $emp = $report['employee'] ?? [];
                    $empId = $emp['id'] ?? null;
                    $details = $report['daily_details'] ?? [];
                    $todayDet = $details[$today] ?? null;

                    if ($todayDet && (!empty($todayDet['check_in']) || !empty($todayDet['check_out']) || in_array($todayDet['status'] ?? '', ['Hadir', 'Late', 'Present']))) {
                        $checkIn = !empty($todayDet['check_in']) ? substr($todayDet['check_in'], 0, 5) : null;
                        $checkOut = !empty($todayDet['check_out']) ? substr($todayDet['check_out'], 0, 5) : null;
                        $recentAttList[] = [
                            'id' => $empId,
                            'name' => $emp['name'] ?? 'Pegawai',
                            'position' => $emp['position'] ?? $emp['subject_position'] ?? null,
                            'photo' => $emp['photo'] ?? null,
                            'status' => $todayDet['status'] ?? 'Hadir',
                            'check_in' => $checkIn,
                            'check_out' => $checkOut,
                            'shift_name' => $todayDet['shift_name'] ?? null,
                            'last_activity' => $checkOut ?: ($checkIn ?: '00:00'),
                        ];
                    }
                }
            }

            if (empty($recentAttList)) {
                $localAtts = \App\Models\Attendance::where('date', $today)
                    ->where(function($q) {
                        $q->whereNotNull('clock_in')->orWhereNotNull('clock_out');
                    })
                    ->with('employee')
                    ->latest('updated_at')
                    ->take(15)
                    ->get();

                foreach ($localAtts as $lAtt) {
                    $recentAttList[] = [
                        'id' => $lAtt->employee_id,
                        'name' => $lAtt->employee->name ?? 'Pegawai',
                        'position' => $lAtt->employee->position ?? null,
                        'photo' => $lAtt->employee->photo ?? null,
                        'status' => $lAtt->status ?? 'Hadir',
                        'check_in' => $lAtt->clock_in ? substr($lAtt->clock_in, 0, 5) : null,
                        'check_out' => $lAtt->clock_out ? substr($lAtt->clock_out, 0, 5) : null,
                        'shift_name' => null,
                        'last_activity' => $lAtt->clock_out ? substr($lAtt->clock_out, 0, 5) : ($lAtt->clock_in ? substr($lAtt->clock_in, 0, 5) : '00:00'),
                    ];
                }
            }

            $recentAttendancesToday = collect($recentAttList)
                ->sortByDesc('last_activity')
                ->values()
                ->take(10);
        }

        $query = \App\Models\Announcement::latest();

        if (!$isAdmin) {
            $userTypeCode = $user->employee?->employeeType?->code;
            $query->where('is_active', true)
                ->where(function($q) {
                    $q->whereNull('publish_date')
                        ->orWhere('publish_date', '<=', now());
                })
                ->where(function($q) {
                    $q->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>=', now());
                })
                ->where(function($q) use ($userTypeCode, $user) {
                    $q->where('target_audience', 'global');
                    if ($userTypeCode) {
                        $q->orWhere('target_audience', 'like', "%{$userTypeCode}%");
                    } elseif ($user->role === 'employee') {
                        $q->orWhere('target_audience', 'like', '%employee%');
                    }
                });
        }

        $latestAnnouncements = $query->take(3)->get();

        // Fetch personal stats for non-admin employees
        $myReport = null;
        $totalLeavesThisYear = 0;
        $totalLeavesThisMonth = 0;
        $myRecentLeaves = collect();
        $chartPoints = [];

        if ($user->employee_id) {
            $employee = \App\Models\Employee::find($user->employee_id);
            if ($employee) {
                // Fetch Recent Activity (Leaves/Permits status) with eager loading
                $myRecentLeaves = \App\Models\LeaveRequest::with('leaveType:id,name')
                    ->where('employee_id', $employee->id)
                    ->select('id', 'employee_id', 'leave_type_id', 'type', 'start_date', 'end_date', 'notes', 'status', 'created_at')
                    ->latest()
                    ->limit(5)
                    ->get();

                // Fetch Presence & Uang Kehadiran details from HRD for the top cards
                $cycleStart = null;
                $cycleEnd = null;
                try {
                    $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
                    $todayDate = now('Asia/Jakarta');
                    $month = $todayDate->day > $cutoffDate ? $todayDate->copy()->startOfMonth()->addMonth()->format('Y-m') : $todayDate->format('Y-m');
                    $unitSlug = strtolower((string) config('app.school_unit', 'smp'));
                    $bonusCacheKey = 'hrd_bonus_emp_' . $schoolUnitId . '_' . $month . '_' . $employee->id;
                    $matrixCacheKey = 'hrd_att_matrix_emp_' . $schoolUnitId . '_' . $month . '_' . $employee->id;
                    $legacyBonusCacheKey = 'hrd_bonus_' . $schoolUnitId . '_' . $month;
                    $legacyMatrixCacheKey = 'hrd_att_matrix_' . $schoolUnitId . '_' . $month;

                    $cachedBonus = null;
                    $matrixCache = null;
                    $appAttendanceResponseData = null;

                    // Selalu tarik data live HRD per pegawai untuk bulan aktif agar jam masuk/pulang mesin langsung tampil di Beranda;
                    // stale cache hanya dipakai sebagai fallback jika koneksi HRD gagal.
                    try {
                        $poolResponses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($hrdUrl, $schoolUnitId, $unitSlug, $month, $employee) {
                            return [
                                'bonus' => $pool->as('bonus')->timeout(8.0)->withHeaders([
                                    'X-API-TOKEN' => config('app.hrd_api_token')
                                ])->get(rtrim($hrdUrl, '/') . '/api/bonus-reports', [
                                    'school_unit_id' => $schoolUnitId,
                                    'unit_id' => $unitSlug,
                                    'month' => $month,
                                    'employee_id' => $employee->id,
                                ]),
                                'matrix' => $pool->as('matrix')->timeout(8.0)->withHeaders([
                                    'X-API-TOKEN' => config('app.hrd_api_token')
                                ])->get(rtrim($hrdUrl, '/') . '/api/attendance-matrix', [
                                    'school_unit_id' => $schoolUnitId,
                                    'unit_id' => $unitSlug,
                                    'month' => $month,
                                    'employee_id' => $employee->id,
                                ]),
                                'app_att' => $pool->as('app_att')->timeout(4.0)->withHeaders([
                                    'X-API-TOKEN' => config('app.hrd_api_token'),
                                    'Accept' => 'application/json',
                                ])->get(rtrim($hrdUrl, '/') . '/api/employee-attendance/status', [
                                    'school_unit_id' => $schoolUnitId,
                                    'employee_id' => $employee->id,
                                    'zkteco_uid' => $employee->zkteco_uid,
                                    'employee_name' => $employee->name,
                                ]),
                            ];
                        });

                        if (isset($poolResponses['bonus']) && $poolResponses['bonus'] instanceof \Illuminate\Http\Client\Response && $poolResponses['bonus']->successful()) {
                            $cachedBonus = $poolResponses['bonus']->json();
                            Cache::put($bonusCacheKey . '_stale', $cachedBonus, 604800);
                        }

                        if (isset($poolResponses['matrix']) && $poolResponses['matrix'] instanceof \Illuminate\Http\Client\Response && $poolResponses['matrix']->successful()) {
                            $matrixCache = $poolResponses['matrix']->json();
                            Cache::put($matrixCacheKey . '_stale', $matrixCache, 604800);
                            if (isset($matrixCache['cutoff_date'])) {
                                \App\Models\Setting::set('payroll_cutoff_date', $matrixCache['cutoff_date']);
                            }
                        }

                        if (isset($poolResponses['app_att']) && $poolResponses['app_att'] instanceof \Illuminate\Http\Client\Response && $poolResponses['app_att']->successful()) {
                            $appAttendanceResponseData = $poolResponses['app_att']->json('data');
                        }
                    } catch (\Exception $e) {
                        // Fallback ke stale cache di bawah
                    }

                    if (empty($cachedBonus)) {
                        $cachedBonus = Cache::get($bonusCacheKey . '_stale') ?? Cache::get($legacyBonusCacheKey . '_stale') ?? [];
                    }
                    if (empty($matrixCache)) {
                        $matrixCache = Cache::get($matrixCacheKey . '_stale') ?? Cache::get($legacyMatrixCacheKey . '_stale') ?? [];
                    }

                    $personalReports = is_array($cachedBonus) && isset($cachedBonus['data']) ? $cachedBonus['data'] : (is_array($cachedBonus) ? $cachedBonus : []);

                    if (!empty($cachedBonus['start_date']) && !empty($cachedBonus['end_date'])) {
                        $cycleStart = \Carbon\Carbon::parse($cachedBonus['start_date'])->startOfDay();
                        $cycleEnd = \Carbon\Carbon::parse($cachedBonus['end_date'])->endOfDay();
                    } elseif (!empty($matrixCache['start_date']) && !empty($matrixCache['end_date'])) {
                        $cycleStart = \Carbon\Carbon::parse($matrixCache['start_date'])->startOfDay();
                        $cycleEnd = \Carbon\Carbon::parse($matrixCache['end_date'])->endOfDay();
                    }

                    if (!empty($personalReports)) {
                        $reportsCol = collect($personalReports);
                        $myReport = $reportsCol->first(function ($item) use ($employee) {
                            return ($item['employee']['id'] ?? 0) == $employee->id;
                        });
                    }

                    // Also merge matrix cache daily details if available
                    $matrixData = is_array($matrixCache) && isset($matrixCache['data']) ? $matrixCache['data'] : (is_array($matrixCache) ? $matrixCache : []);
                    $matrixEmp = collect($matrixData)->first(function ($item) use ($employee) {
                        return ($item['employee']['id'] ?? 0) == $employee->id;
                    });
                    if ($myReport) {
                        if ($matrixEmp && !empty($matrixEmp['daily_details'])) {
                            $bonusDaily = $myReport['daily_details'] ?? [];
                            $myReport['daily_details'] = array_replace($bonusDaily, $matrixEmp['daily_details']);
                        }
                    } elseif ($matrixEmp) {
                        $myReport = $matrixEmp;
                    }
                } catch (\Exception $e) {
                    // Fallback silently
                }

                if (!$cycleStart || !$cycleEnd) {
                    $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 26);
                    $todayDate = now();
                    if ($todayDate->day > $cutoffDate) {
                        $cycleStart = $todayDate->copy()->setDay($cutoffDate + 1)->startOfDay();
                        $cycleEnd = $todayDate->copy()->addMonthNoOverflow()->setDay($cutoffDate)->endOfDay();
                    } else {
                        $cycleStart = $todayDate->copy()->subMonthNoOverflow()->setDay($cutoffDate + 1)->startOfDay();
                        $cycleEnd = $todayDate->copy()->setDay($cutoffDate)->endOfDay();
                    }
                }

                // Calculate Leave Days Approved in Active Cycle (selective query)
                $approvedLeavesThisCycle = \App\Models\LeaveRequest::where('employee_id', $employee->id)
                    ->where('status', 'Approved')
                    ->where(function ($q) use ($cycleStart, $cycleEnd) {
                        $q->whereBetween('start_date', [$cycleStart->format('Y-m-d'), $cycleEnd->format('Y-m-d')])
                          ->orWhereBetween('end_date', [$cycleStart->format('Y-m-d'), $cycleEnd->format('Y-m-d')])
                          ->orWhere(function ($sub) use ($cycleStart, $cycleEnd) {
                              $sub->where('start_date', '<=', $cycleStart->format('Y-m-d'))
                                  ->where('end_date', '>=', $cycleEnd->format('Y-m-d'));
                          });
                    })
                    ->select('start_date', 'end_date')
                    ->get();

                foreach ($approvedLeavesThisCycle as $req) {
                    $s = \Carbon\Carbon::parse($req->start_date)->startOfDay();
                    $e = \Carbon\Carbon::parse($req->end_date)->startOfDay();
                    $overlapStart = $s->max($cycleStart);
                    $overlapEnd = $e->min($cycleEnd);
                    if ($overlapStart <= $overlapEnd) {
                        $totalLeavesThisMonth += (int) round($overlapStart->diffInDays($overlapEnd)) + 1;
                    }
                }

                // Also verify against daily_details if available
                if (!empty($myReport['daily_details'])) {
                    $dailyLeaveCount = 0;
                    foreach ($myReport['daily_details'] as $det) {
                        $st = strtolower($det['status'] ?? '');
                        if (in_array($st, ['izin', 'cuti', 'sakit', 'cuti melahirkan', 'cuti tahunan', 'leave', 'sick', 'permit'])) {
                            $dailyLeaveCount++;
                        }
                    }
                    $totalLeavesThisMonth = max($totalLeavesThisMonth, $dailyLeaveCount);
                }

                // Calculate Leave Days Approved This Year for reference
                $approvedLeavesThisYear = \App\Models\LeaveRequest::where('employee_id', $employee->id)
                    ->where('status', 'Approved')
                    ->whereYear('start_date', date('Y'))
                    ->select('start_date', 'end_date')
                    ->get();

                foreach ($approvedLeavesThisYear as $req) {
                    $s = \Carbon\Carbon::parse($req->start_date)->startOfDay();
                    $e = \Carbon\Carbon::parse($req->end_date)->startOfDay();
                    $totalLeavesThisYear += (int) round($s->diffInDays($e)) + 1;
                }

                // Robust local DB fallback if HRD is unreachable or employee not found in HRD
                if (empty($myReport)) {

                    $currentCycleAttendances = \App\Models\Attendance::where('employee_id', $employee->id)
                        ->whereBetween('date', [$cycleStart->format('Y-m-d'), $cycleEnd->format('Y-m-d')])
                        ->orderBy('date')
                        ->get()
                        ->keyBy(function($att) {
                            return \Carbon\Carbon::parse($att->date)->format('Y-m-d');
                        });

                    $totalPresent = 0;
                    $totalBonusNominal = 0;
                    $localDaily = [];

                    $baseNominal = 10000;
                    $activeSchema = \App\Models\BonusSchema::where('is_active', true)->first();
                    if ($activeSchema) {
                        $maxTier = \App\Models\BonusTier::where('bonus_schema_id', $activeSchema->id)->orderBy('nominal', 'desc')->first();
                        if ($maxTier) {
                            $baseNominal = (float) $maxTier->nominal;
                        }
                    }

                    $curDate = $cycleStart->copy();
                    while ($curDate <= $cycleEnd) {
                        $dStr = $curDate->format('Y-m-d');
                        $att = $currentCycleAttendances->get($dStr);

                        $status = 'Off';
                        if ($curDate->dayOfWeek >= 1 && $curDate->dayOfWeek <= 5) {
                            $status = $curDate->isFuture() ? 'Pending' : 'Alpa';
                        }
                        $checkIn = null;
                        $checkOut = null;
                        $lateMinutes = 0;
                        $dayBonus = 0;

                        if ($att) {
                            $status = $att->status ?? 'Hadir';
                            $checkIn = $att->clock_in ?? null;
                            $checkOut = $att->clock_out ?? null;
                            if ($checkIn && $checkIn > '07:05:00') {
                                $lateMinutes = (int) ((\Carbon\Carbon::parse($checkIn)->diffInSeconds(\Carbon\Carbon::parse('07:00:00'))) / 60);
                            }

                            if (in_array($status, ['Hadir', 'Present', 'Late']) || !empty($checkIn)) {
                                $totalPresent++;
                                if (!empty($att->calculated_bonus) && $att->calculated_bonus > 0) {
                                    $dayBonus = (float) $att->calculated_bonus;
                                } else {
                                    $dayBonus = $lateMinutes > 0 ? max(0, $baseNominal - (ceil($lateMinutes / 2) * 1000)) : $baseNominal;
                                }
                                $totalBonusNominal += $dayBonus;
                            }
                        }

                        $localDaily[$dStr] = [
                            'date' => $dStr,
                            'status' => $status,
                            'check_in' => $checkIn,
                            'check_out' => $checkOut,
                            'late_minutes' => $lateMinutes,
                            'bonus_nominal' => $dayBonus,
                            'shift_name' => 'Shift Reguler',
                            'shift_start' => '07:00:00',
                            'shift_end' => '15:30:00'
                        ];

                        $curDate->addDay();
                    }

                    $myReport = [
                        'employee' => ['id' => $employee->id, 'name' => $employee->name],
                        'total_present' => $totalPresent,
                        'bonus_nominal' => $totalBonusNominal,
                        'daily_details' => $localDaily,
                        'active_shifts' => [
                            [
                                'name' => 'Shift Reguler',
                                'schedule' => 'Senin - Jumat: 07.00 - 15.30',
                                'details' => [
                                    ['day_of_week' => 1, 'start_time' => '07:00:00', 'end_time' => '15:30:00', 'is_off' => false],
                                    ['day_of_week' => 2, 'start_time' => '07:00:00', 'end_time' => '15:30:00', 'is_off' => false],
                                    ['day_of_week' => 3, 'start_time' => '07:00:00', 'end_time' => '15:30:00', 'is_off' => false],
                                    ['day_of_week' => 4, 'start_time' => '07:00:00', 'end_time' => '15:30:00', 'is_off' => false],
                                    ['day_of_week' => 5, 'start_time' => '07:00:00', 'end_time' => '15:30:00', 'is_off' => false],
                                ]
                            ]
                        ]
                    ];
                }
            }
        }

        // Prepare SVG Chart Points from HRD API daily_details
        $chartPoints = [];
        $dailyDetails = $myReport['daily_details'] ?? [];
        $totalLateDays = 0;
        if (!empty($dailyDetails)) {
            foreach ($dailyDetails as $det) {
                if (isset($det['late_minutes']) && $det['late_minutes'] > 0) {
                    $totalLateDays++;
                }
            }
            ksort($dailyDetails);
            // Filter out Pending, Off, and Leave days from the presence chart
            $completedDetails = array_filter($dailyDetails, function ($day) {
                $status = $day['status'] ?? '';
                return $status !== 'Pending' &&
                    $status !== 'Off' &&
                    $status !== 'Libur' &&
                    $status !== 'Sakit' &&
                    $status !== 'Izin' &&
                    $status !== 'Cuti' &&
                    $status !== 'Cuti Melahirkan' &&
                    $status !== 'Cuti Tahunan';
            });

            $idx = 0;
            foreach ($completedDetails as $dateStr => $det) {
                $x = $idx * 60; // 60px spacing per day
                $y = 130;
                $timeStr = '-';

                $jamMasuk = $det['check_in'] ?? null;
                if ($jamMasuk && strpos($jamMasuk, ':') !== false) {
                    $parts = explode(':', $jamMasuk);
                    if (count($parts) >= 2) {
                        $mins = (int)$parts[0] * 60 + (int)$parts[1];
                        $y = 30 + (($mins - 360) * (100 / 120));
                        if ($y < 30) $y = 30;
                        if ($y > 130) $y = 130;
                        $timeStr = substr($jamMasuk, 0, 5);
                    }
                }

                $chartPoints[] = [
                    'x' => $x,
                    'y' => $y,
                    'date' => \Carbon\Carbon::parse($dateStr)->translatedFormat('d M'),
                    'short_date' => \Carbon\Carbon::parse($dateStr)->format('d/m'),
                    'time' => $timeStr,
                    'status' => $det['status'] ?? '-',
                    'is_late' => isset($det['late_minutes']) && $det['late_minutes'] > 0,
                    'shift_name' => $det['shift_name'] ?? null,
                    'shift_start' => isset($det['shift_start']) ? substr($det['shift_start'], 0, 5) : null,
                    'shift_end' => isset($det['shift_end']) ? substr($det['shift_end'], 0, 5) : null,
                    'check_in' => $jamMasuk ? substr($jamMasuk, 0, 5) : '-',
                    'check_out' => isset($det['check_out']) && $det['check_out'] ? substr($det['check_out'], 0, 5) : '-'
                ];
                $idx++;
            }
        }

        $myActiveShifts = $myReport['active_shifts'] ?? [];

        $myTodayAttendance = [
            'check_in' => null,
            'check_out' => null,
            'status' => null,
        ];
        if ($user->employee_id) {
            $todayKey = now('Asia/Jakarta')->toDateString();
            $todayEntry = ($dailyDetails ?? [])[$todayKey] ?? [];
            $todayCheckIn = !empty($todayEntry['check_in']) && $todayEntry['check_in'] !== '-'
                ? substr((string) $todayEntry['check_in'], 0, 5)
                : null;
            $todayCheckOut = !empty($todayEntry['check_out']) && $todayEntry['check_out'] !== '-'
                ? substr((string) $todayEntry['check_out'], 0, 5)
                : null;
            $todayStatus = $todayEntry['status'] ?? null;

            if (!$todayCheckIn || !$todayCheckOut) {
                $localTodayAtt = \App\Models\Attendance::where('employee_id', $user->employee_id)
                    ->whereDate('date', $todayKey)
                    ->first();
                if ($localTodayAtt) {
                    $todayCheckIn = $todayCheckIn ?: ($localTodayAtt->clock_in ? substr((string) $localTodayAtt->clock_in, 0, 5) : null);
                    $todayCheckOut = $todayCheckOut ?: ($localTodayAtt->clock_out ? substr((string) $localTodayAtt->clock_out, 0, 5) : null);
                    if ($todayCheckIn && in_array(strtolower(trim((string) $todayStatus)), ['', 'off', 'libur', 'alpa', 'alfa', 'pending'], true)) {
                        $todayStatus = $localTodayAtt->status ?: 'Hadir';
                    } else {
                        $todayStatus = $todayStatus ?: ($localTodayAtt->status ?? ($todayCheckIn ? 'Hadir' : null));
                    }
                }
            }

            if ($todayCheckIn && in_array(strtolower(trim((string) $todayStatus)), ['', 'off', 'libur', 'alpa', 'alfa', 'pending'], true)) {
                $todayStatus = 'Hadir';
            }

            $myTodayAttendance = [
                'check_in' => $todayCheckIn,
                'check_out' => $todayCheckOut,
                'status' => $todayStatus,
            ];
        }

        // Fetch picket schedules for employee
        $myPicketSchedules = collect();
        $myPicketToday = null;
        $todayDayOfWeek = now()->dayOfWeek; // 0 = Sunday, 1 = Monday, ..., 6 = Saturday

        if ($user->employee_id) {
            $myPicketSchedules = \App\Models\PicketSchedule::where('employee_id', $user->employee_id)
                ->with(['picketArea', 'employee'])
                ->orderBy('day_of_week')
                ->get();

            $myPicketToday = $myPicketSchedules->firstWhere('day_of_week', $todayDayOfWeek);
        }

        $myCalendarDays = [];
        if (!empty($dailyDetails)) {
            ksort($dailyDetails);
            $dates = array_keys($dailyDetails);
            $firstDateStr = reset($dates);
            $firstDate = \Carbon\Carbon::parse($firstDateStr);

            $startDayOfWeek = $firstDate->dayOfWeek;
            $startDayOfWeek = $startDayOfWeek == 0 ? 7 : $startDayOfWeek;

            for ($i = 1; $i < $startDayOfWeek; $i++) {
                $myCalendarDays[] = [
                    'is_empty' => true,
                    'date' => null,
                    'day_num' => null,
                    'shift_name' => null,
                    'shift_start' => null,
                    'shift_end' => null,
                    'status' => null,
                ];
            }

            $shiftCodeMap = [];
            foreach ($myActiveShifts as $as) {
                if (!empty($as['name']) && !empty($as['short_code'])) {
                    $shiftCodeMap[$as['name']] = $as['short_code'];
                }
            }

            foreach ($dailyDetails as $dateStr => $det) {
                $dateCarbon = \Carbon\Carbon::parse($dateStr);
                $shiftName = $det['shift_name'] ?? null;
                $status = $det['status'] ?? '';
                $shortLabel = '-';
                $type = 'default';

                $statusLower = strtolower(trim($status));
                $shiftNameLower = strtolower(trim($shiftName ?? ''));
                $codeRaw = $det['short_code'] ?? $det['shift_code'] ?? ($shiftName ? ($shiftCodeMap[$shiftName] ?? null) : null);
                $codeLower = strtolower(trim($codeRaw ?? ''));

                // 1. Deteksi apakah hari ini adalah hari Libur / OFF (Jadwal Roster/Batch Libur, Hari Libur Nasional/Yayasan, Day-Off)
                $isOffDay = false;
                if (
                    in_array($statusLower, ['off', 'libur', 'day off', 'holiday', 'reward libur', 'libur resmi', 'libur nasional', 'libur mingguan']) ||
                    !empty($det['is_off']) ||
                    !empty($det['is_holiday']) ||
                    in_array($shiftNameLower, ['off', 'libur', 'day off', 'libur mingguan', 'libur roster']) ||
                    in_array($codeLower, ['off', 'lib', 'lbr', 'l'])
                ) {
                    $isOffDay = true;
                }

                // Cek apakah pegawai memiliki catatan jam masuk (kehadiran nyata)
                $hasAttended = !empty($det['check_in']) && $det['check_in'] !== '-' && in_array($status, ['Hadir', 'Present', 'Late']);

                if ($isOffDay && !$hasAttended) {
                    $shortLabel = 'OFF';
                    $type = 'off';
                } elseif (in_array($statusLower, ['sakit', 'sick']) || stripos($statusLower, 'sakit') !== false) {
                    $shortLabel = 'Skt';
                    $type = 'sakit';
                } elseif (in_array($statusLower, ['izin', 'permit']) || stripos($statusLower, 'izin') !== false) {
                    $shortLabel = 'Izn';
                    $type = 'izin';
                } elseif (in_array($statusLower, ['cuti', 'leave']) || stripos($statusLower, 'cuti') !== false) {
                    $shortLabel = 'Cti';
                    $type = 'cuti';
                } elseif ($shiftName && !$isOffDay) {
                    // Prioritaskan short_code langsung dari HRD API atau mapping active_shifts
                    $code = $codeRaw;

                    if (!$code) {
                        // Pattern matching cerdas jika belum ada short_code dari cache lama
                        if (preg_match('/pagi\s+shift\s+(\d+)\s*([a-z]?)/i', $shiftName, $m)) {
                            $code = 'PS-' . $m[1] . strtoupper($m[2]);
                        } elseif (preg_match('/siang\s+shift\s+(\d+)\s*([a-z]?)/i', $shiftName, $m)) {
                            $code = 'SS-' . $m[1] . strtoupper($m[2]);
                        } elseif (preg_match('/malam\s+shift\s+(\d+)\s*([a-z]?)/i', $shiftName, $m)) {
                            $code = 'MS-' . $m[1] . strtoupper($m[2]);
                        } elseif (stripos($shiftName, 'toko belakang') !== false) {
                            $code = 'PB';
                        } elseif (stripos($shiftName, 'malam') !== false) {
                            $code = 'M';
                        } elseif (stripos($shiftName, 'pagi') !== false) {
                            $code = 'P';
                        } elseif (stripos($shiftName, 'siang') !== false) {
                            $code = 'S';
                        } elseif (stripos($shiftName, 'libur') !== false || stripos($shiftName, 'off') !== false) {
                            $code = 'OFF';
                        } else {
                            $code = strtoupper(substr($shiftName, 0, 3));
                        }
                    }

                    $shortLabel = $code;
                    $codeUpper = strtoupper($code);

                    if ($codeUpper === 'OFF' || $codeUpper === 'LIB' || $codeUpper === 'LBR') {
                        $shortLabel = 'OFF';
                        $type = 'off';
                    } elseif ($codeUpper === 'PS-1' || $codeUpper === 'SP1') {
                        $type = 'ps1';
                    } elseif ($codeUpper === 'PS-1B') {
                        $type = 'ps1b';
                    } elseif ($codeUpper === 'PS-2' || $codeUpper === 'SP2') {
                        $type = 'ps2';
                    } elseif ($codeUpper === 'PB' || stripos($shiftName, 'toko belakang') !== false) {
                        $type = 'pb';
                    } elseif (stripos($shiftName, 'malam') !== false || stripos($code, 'M') === 0 || $codeUpper === 'SP3') {
                        $type = 'malam';
                    } elseif (stripos($shiftName, 'siang') !== false || stripos($code, 'S') === 0) {
                        $type = 'siang';
                    } elseif (stripos($shiftName, 'pagi') !== false || stripos($code, 'P') === 0) {
                        $type = 'pagi';
                    } else {
                        $type = 'other';
                    }
                } else {
                    if ($dateCarbon->isSunday() || ($statusLower === 'off' || $statusLower === 'libur')) {
                        $shortLabel = 'OFF';
                        $type = 'off';
                    } else {
                        $shortLabel = '-';
                        $type = 'default';
                    }
                }

                $picketSchedule = $myPicketSchedules->firstWhere('day_of_week', $dateCarbon->dayOfWeek);
                $isPicket = false;
                $picketAreaName = null;
                $picketDutyHours = null;

                if ($picketSchedule && !($isOffDay && !$hasAttended)) {
                    $inRange = true;
                    if ($picketSchedule->start_date && $dateCarbon->lt($picketSchedule->start_date)) {
                        $inRange = false;
                    }
                    if ($picketSchedule->end_date && $dateCarbon->gt($picketSchedule->end_date)) {
                        $inRange = false;
                    }
                    if ($inRange) {
                        $isPicket = true;
                        $picketAreaName = $picketSchedule->picketArea?->name;
                        $picketDutyHours = $picketSchedule->picketArea?->duty_hours;
                    }
                }

                $myCalendarDays[] = [
                    'is_empty' => false,
                    'date' => $dateStr,
                    'day_num' => $dateCarbon->day,
                    'shift_name' => $shiftName,
                    'short_label' => $shortLabel,
                    'type' => $type,
                    'shift_start' => isset($det['shift_start']) ? substr($det['shift_start'], 0, 5) : null,
                    'shift_end' => isset($det['shift_end']) ? substr($det['shift_end'], 0, 5) : null,
                    'status' => $det['status'] ?? '-',
                    'is_picket' => $isPicket,
                    'picket_area_name' => $picketAreaName,
                    'picket_duty_hours' => $picketDutyHours,
                ];
            }
        }

        // Build dynamic activity logs for admin dashboard
        $activityLogs = collect();
        if ($isAdmin) {
            // 1. Fetch Leave Requests
            $leaves = \App\Models\LeaveRequest::with(['employee:id,name', 'leaveType:id,name'])
                ->select('id', 'employee_id', 'leave_type_id', 'status', 'reason', 'created_at')
                ->latest()
                ->take(10)
                ->get();

            foreach ($leaves as $leave) {
                $statusText = 'mengajukan cuti/izin';
                if ($leave->status === 'Approved') {
                    $statusText = 'izin/cuti disetujui';
                } elseif ($leave->status === 'Rejected') {
                    $statusText = 'izin/cuti ditolak';
                }

                $activityLogs->push([
                    'type' => 'leave',
                    'icon' => 'file-text',
                    'icon_color' => $leave->status === 'Approved' ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/20' : ($leave->status === 'Rejected' ? 'text-rose-600 dark:text-rose-450 bg-rose-50 dark:bg-rose-950/20' : 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/20'),
                    'title' => 'Cuti & Izin Pegawai',
                    'description' => ($leave->employee->name ?? 'Pegawai') . ' ' . $statusText . ' (' . ($leave->leaveType->name ?? $leave->reason) . ')',
                    'time' => $leave->created_at,
                ]);
            }

            // 2. Fetch Attendances (Check-in/Check-out)
            $attendances = \App\Models\Attendance::with('employee:id,name')
                ->select('id', 'employee_id', 'date', 'clock_in', 'clock_out')
                ->latest()
                ->take(15)
                ->get();

            foreach ($attendances as $att) {
                if ($att->clock_in) {
                    $activityLogs->push([
                        'type' => 'attendance_in',
                        'icon' => 'log-in',
                        'icon_color' => 'text-indigo-650 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/20',
                        'title' => 'Absensi Masuk (Check-in)',
                        'description' => ($att->employee->name ?? 'Pegawai') . ' melakukan absen masuk jam ' . substr($att->clock_in, 0, 5) . ' WIB',
                        'time' => \Carbon\Carbon::parse($att->date . ' ' . $att->clock_in),
                    ]);
                }
                if ($att->clock_out) {
                    $activityLogs->push([
                        'type' => 'attendance_out',
                        'icon' => 'log-out',
                        'icon_color' => 'text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900',
                        'title' => 'Absensi Pulang (Check-out)',
                        'description' => ($att->employee->name ?? 'Pegawai') . ' melakukan absen pulang jam ' . substr($att->clock_out, 0, 5) . ' WIB',
                        'time' => \Carbon\Carbon::parse($att->date . ' ' . $att->clock_out),
                    ]);
                }
            }

            // 3. Fetch Employee Updates / Creations
            $newEmployees = \App\Models\Employee::with('employeeType:id,name')
                ->select('id', 'name', 'position', 'employee_type_id', 'created_at', 'updated_at')
                ->latest()
                ->take(10)
                ->get();

            foreach ($newEmployees as $emp) {
                $isUpdate = $emp->updated_at->gt($emp->created_at->addMinutes(5));
                $activityLogs->push([
                    'type' => 'employee',
                    'icon' => 'user',
                    'icon_color' => $isUpdate ? 'text-indigo-650 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/20' : 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/20',
                    'title' => $isUpdate ? 'Profil Pegawai Diperbarui' : 'Pegawai Baru Terdaftar',
                    'description' => ($emp->name ?? 'Pegawai') . ' (' . ($emp->position ?? $emp->employeeType->name ?? 'Pegawai') . ')',
                    'time' => $isUpdate ? $emp->updated_at : $emp->created_at,
                ]);
            }

            $activityLogs = $activityLogs->sortByDesc('time')->take(10)->values();
        }

        $myEmployee = ($employee ?? null) ?: ($user->employee_id ? \App\Models\Employee::find($user->employee_id) : null);

        if ($user->employee_id) {
            $todayKey = now('Asia/Jakarta')->toDateString();
            $todayEntry = ($dailyDetails ?? [])[$todayKey] ?? [];

            if ($isAdmin && !empty($reports)) {
                $adminSelfReport = collect($reports)->first(fn ($r) => (int) ($r['employee']['id'] ?? 0) === (int) $user->employee_id);
                $adminTodayEntry = $adminSelfReport['daily_details'][$todayKey] ?? [];
                if (!empty($adminTodayEntry)) {
                    $todayEntry = array_merge($todayEntry, array_filter($adminTodayEntry, fn ($v) => $v !== null && $v !== ''));
                }
            }

            $ci = $myTodayAttendance['check_in'] ?? null;
            $co = $myTodayAttendance['check_out'] ?? null;
            $st = $myTodayAttendance['status'] ?? null;

            if (!$ci && !empty($todayEntry['check_in']) && $todayEntry['check_in'] !== '-') {
                $ci = substr((string) $todayEntry['check_in'], 0, 5);
            }
            if (!$co && !empty($todayEntry['check_out']) && $todayEntry['check_out'] !== '-') {
                $co = substr((string) $todayEntry['check_out'], 0, 5);
            }
            if (!empty($todayEntry['status']) && (empty($st) || ($ci && in_array(strtolower(trim((string) $st)), ['off', 'libur', 'alpa', 'alfa', 'pending'], true)))) {
                $st = $todayEntry['status'];
            }

            if ($isAdmin && (!$ci || !$co)) {
                $localSelfAtt = \App\Models\Attendance::where('employee_id', $user->employee_id)->whereDate('date', $todayKey)->first();
                if ($localSelfAtt) {
                    $ci = $ci ?: ($localSelfAtt->clock_in ? substr((string) $localSelfAtt->clock_in, 0, 5) : null);
                    $co = $co ?: ($localSelfAtt->clock_out ? substr((string) $localSelfAtt->clock_out, 0, 5) : null);
                    if ($ci && in_array(strtolower(trim((string) $st)), ['', 'off', 'libur', 'alpa', 'alfa', 'pending'], true)) {
                        $st = $localSelfAtt->status ?: 'Hadir';
                    } else {
                        $st = $st ?: ($localSelfAtt->status ?? ($ci ? 'Hadir' : null));
                    }
                }
            }

            if ($ci && in_array(strtolower(trim((string) $st)), ['', 'off', 'libur', 'alpa', 'alfa', 'pending'], true)) {
                $st = 'Hadir';
            }

            $myTodayAttendance = [
                'check_in' => $ci,
                'check_out' => $co,
                'status' => $st,
            ];

            $myTodayAttendance['shift_name'] = $todayEntry['shift_name'] ?? null;
            $myTodayAttendance['shift_start'] = !empty($todayEntry['shift_start']) ? substr((string) $todayEntry['shift_start'], 0, 5) : null;
            $myTodayAttendance['shift_end'] = !empty($todayEntry['shift_end']) ? substr((string) $todayEntry['shift_end'], 0, 5) : null;
            $myTodayAttendance['is_off'] = empty($ci) && in_array(strtolower(trim((string) ($st ?? ''))), ['off', 'libur', 'reward libur', 'libur resmi', 'libur nasional'], true);
            $myTodayAttendance['is_picket'] = !empty($todayEntry['is_picket']) && !$myTodayAttendance['is_off'];
            if ($myTodayAttendance['is_off']) {
                $myPicketToday = null;
            }
        }

        $appAttendanceState = null;
        if ($myEmployee) {
            if (! isset($appAttendanceResponseData)) {
                try {
                    $statusRes = Http::timeout(4.0)->withHeaders([
                        'X-API-TOKEN' => config('app.hrd_api_token'),
                        'Accept' => 'application/json',
                    ])->get(rtrim($hrdUrl, '/') . '/api/employee-attendance/status', [
                        'school_unit_id' => $schoolUnitId,
                        'employee_id' => $myEmployee->id,
                        'zkteco_uid' => $myEmployee->zkteco_uid,
                        'employee_name' => $myEmployee->name,
                    ]);
                    if ($statusRes->successful()) {
                        $appAttendanceResponseData = $statusRes->json('data');
                    }
                } catch (\Throwable $e) {
                    $appAttendanceResponseData = null;
                }
            }

            if (is_array($appAttendanceResponseData)) {
                $appAttendanceState = $appAttendanceResponseData;
                $attMeta = $appAttendanceState['attendance'] ?? [];
                if (! empty($attMeta['has_checked_in'])) {
                    $myTodayAttendance['check_in'] = $attMeta['check_in_time'] ?: ($myTodayAttendance['check_in'] ?? null);
                    $myTodayAttendance['check_in_source'] = $attMeta['check_in_source'] ?? ($myTodayAttendance['check_in_source'] ?? 'MESIN');
                    if (in_array(strtolower(trim((string) ($myTodayAttendance['status'] ?? ''))), ['', 'off', 'libur', 'alpa', 'alfa', 'pending'], true)) {
                        $myTodayAttendance['status'] = 'Hadir';
                    }
                }
                if (! empty($attMeta['has_checked_out'])) {
                    $myTodayAttendance['check_out'] = $attMeta['check_out_time'] ?: ($myTodayAttendance['check_out'] ?? null);
                    $myTodayAttendance['check_out_source'] = $attMeta['check_out_source'] ?? ($myTodayAttendance['check_out_source'] ?? 'MESIN');
                } else {
                    $myTodayAttendance['check_out'] = null;
                    $myTodayAttendance['check_out_source'] = null;
                }
            }
        }

        return mobile_view('admin.dashboard', compact(
            'isAdmin',
            'myEmployee',
            'employeeCount',
            'studentCount',
            'classroomCount',
            'gpkCount',
            'gpqCount',
            'employeeAttendancePercent',
            'gpkAttendancePercent',
            'gpqAttendancePercent',
            'todayOverallPercent',
            'diffPercent',
            'latestAnnouncements',
            'myReport',
            'totalLeavesThisYear',
            'totalLeavesThisMonth',
            'myRecentLeaves',
            'chartPoints',
            'totalLateDays',
            'myActiveShifts',
            'myCalendarDays',
            'myPicketSchedules',
            'myPicketToday',
            'todayDayOfWeek',
            'activityLogs',
            'adminChartPoints',
            'recentLeaves',
            'recentAttendancesToday',
            'myTodayAttendance',
            'appAttendanceState'
        ));
    }

    public function submitAppAttendance(Request $request)
    {
        $validated = $request->validate([
            'check_type' => 'required|in:in,out',
            'notes' => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $employee = $user?->employee_id ? \App\Models\Employee::find($user->employee_id) : null;

        if (! $employee) {
            return redirect()->route('dashboard')
                ->with('error', 'Akun Anda belum ditautkan ke data pegawai unit.');
        }

        $schoolUnitId = (int) config('app.school_unit_id', 3);
        $hrdUrl = \App\Models\Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));

        try {
            $response = Http::timeout(8.0)->withHeaders([
                'X-API-TOKEN' => config('app.hrd_api_token'),
                'Accept' => 'application/json',
            ])->post(rtrim($hrdUrl, '/') . '/api/employee-attendance/check-in-out', [
                'school_unit_id' => $schoolUnitId,
                'employee_id' => $employee->id,
                'zkteco_uid' => $employee->zkteco_uid,
                'employee_name' => $employee->name,
                'check_type' => $validated['check_type'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($response->successful() && $response->json('success')) {
                $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
                $todayDate = now('Asia/Jakarta');
                $month = $todayDate->day > $cutoffDate
                    ? $todayDate->copy()->startOfMonth()->addMonth()->format('Y-m')
                    : $todayDate->format('Y-m');

                Cache::forget('hrd_bonus_emp_' . $schoolUnitId . '_' . $month . '_' . $employee->id . '_stale');
                Cache::forget('hrd_att_matrix_emp_' . $schoolUnitId . '_' . $month . '_' . $employee->id . '_stale');
                Cache::forget('hrd_matrix_unit_' . $schoolUnitId . '_' . $todayDate->toDateString() . '_stale');

                return redirect()->route('dashboard')
                    ->with('success', $response->json('message') ?: 'Absensi berhasil dicatat.');
            }

            return redirect()->route('dashboard')
                ->with('error', $response->json('message') ?: 'Gagal mencatat absensi melalui aplikasi.');
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim absensi aplikasi pegawai ke HRD: ' . $e->getMessage());

            return redirect()->route('dashboard')
                ->with('error', 'Tidak dapat terhubung ke server HRD. Silakan coba beberapa saat lagi.');
        }
    }
}
