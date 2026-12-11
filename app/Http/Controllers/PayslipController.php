<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PayslipController extends Controller
{
    public function index(Request $request)
    {
        $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
        $today = Carbon::now();
        $defaultPeriod = $today->day > $cutoffDate ? $today->format('Y-m') : $today->copy()->subMonth()->format('Y-m');
        $defaultYear = (int) substr($defaultPeriod, 0, 4);

        $hrdUrl = \App\Models\Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));
        $unitId = config('app.school_unit_id', 3);

        $user = auth()->user();
        $isSuperAdmin = $user && $user->hasRole('super_admin');

        $month = $request->input('month', $defaultPeriod);
        $year = max(2020, min((int) $today->year + 1, (int) $request->input('year', $defaultYear)));

        $payslips = [];
        $payslipRecords = collect();
        $availableYears = [$defaultYear];
        $globalNote = '';
        $periodNote = '';
        $defaultPeriodNote = '';
        $employees = collect();
        $myEmployee = null;

        if ($isSuperAdmin) {
            try {
                $response = Http::timeout(10)->withHeaders([
                    'X-API-TOKEN' => config('app.hrd_api_token'),
                ])->get(rtrim($hrdUrl, '/') . '/api/payslips', [
                    'school_unit_id' => $unitId,
                    'month' => $month,
                ]);

                if ($response->successful()) {
                    $payslips = $response->json('data') ?? [];
                    $globalNote = $response->json('global_note') ?? '';
                    $periodNote = $response->json('period_note') ?? '';
                }
            } catch (\Exception $e) {
                // Ignore connection errors cleanly
            }

            $employees = Employee::with('employeeType')
                ->get()
                ->filter(function ($emp) use ($payslips, $month) {
                    $hasSlip = !empty($payslips[$emp->id]['file_url']) || !empty($payslips[$emp->id]['attachment_url']);
                    $notes = trim((string) ($emp->notes ?? ''));

                    if (preg_match('/\[Mutasi\]\s+Dipindahkan\b.*?\bper\s+(\d{2})-(\d{2})-(\d{4})/i', $notes, $m)) {
                        $mutationMonth = "{$m[3]}-{$m[2]}";
                        if ($month >= $mutationMonth) {
                            return false;
                        }
                        return $hasSlip;
                    }

                    if (str_starts_with($notes, '[Mutasi] Dipindahkan')) {
                        return false;
                    }

                    $statusLower = strtolower(trim((string) ($emp->status ?? 'active')));
                    if (in_array($statusLower, ['inactive', 'nonaktif', '0', 'false'], true)) {
                        return $hasSlip;
                    }

                    return true;
                })
                ->map(function ($emp) use ($payslips) {
                    $emp->payslip_url = $payslips[$emp->id]['file_url'] ?? null;
                    $emp->original_filename = $payslips[$emp->id]['original_filename'] ?? null;
                    $emp->attachment_url = $payslips[$emp->id]['attachment_url'] ?? null;
                    $emp->original_attachment_name = $payslips[$emp->id]['original_attachment_name'] ?? null;
                    return $emp;
                })
                ->sortBy('name')
                ->values();
        } else {
            if ($user?->employee_id) {
                $myEmployee = Employee::with('employeeType')->find($user->employee_id);
                if ($myEmployee) {
                    $employees->push($myEmployee);
                }

                try {
                    $response = Http::timeout(10)->withHeaders([
                        'X-API-TOKEN' => config('app.hrd_api_token'),
                    ])->get(rtrim($hrdUrl, '/') . '/api/payslips', [
                        'school_unit_id' => $unitId,
                        'year' => $year,
                        'employee_id' => $user->employee_id,
                    ]);

                    if ($response->successful()) {
                        $globalNote = $response->json('global_note') ?? '';
                        $defaultPeriod = $response->json('default_period') ?: $defaultPeriod;
                        $defaultPeriodNote = $response->json('default_period_note') ?? '';
                        $apiYears = $response->json('available_years');
                        if (is_array($apiYears) && !empty($apiYears)) {
                            $availableYears = $apiYears;
                        }
                        $payslipRecords = collect($response->json('data') ?? [])
                            ->filter(fn ($item) => is_array($item) && !empty($item['period']) && (!empty($item['file_url']) || !empty($item['attachment_url'])))
                            ->sortByDesc('period')
                            ->values();
                    }
                } catch (\Exception $e) {
                    // Ignore connection errors cleanly
                }
            }

            $availableYears = collect($availableYears)
                ->map(fn ($y) => (int) $y)
                ->push($defaultYear)
                ->push($year)
                ->filter(fn ($y) => $y > 2000)
                ->unique()
                ->sortDesc()
                ->values()
                ->all();
        }

        return mobile_view('admin.payslips.index', compact(
            'employees',
            'month',
            'year',
            'defaultYear',
            'defaultPeriod',
            'defaultPeriodNote',
            'availableYears',
            'payslipRecords',
            'myEmployee',
            'globalNote',
            'periodNote'
        ));
    }
}
