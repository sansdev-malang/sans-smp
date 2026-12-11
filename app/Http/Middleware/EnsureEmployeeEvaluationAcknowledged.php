<?php

namespace App\Http\Middleware;

use App\Models\EmployeeEvaluation;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeEvaluationAcknowledged
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()?->employee_id) {
            return $next($request);
        }

        $user = Auth::user();
        $employeeId = (int) $user->employee_id;

        if ($request->routeIs('logout', 'login', 'password.*', 'impersonate.leave', 'offline')
            || $request->is('api/*', 'pwa-*', 'manifest.json', 'sw.js', 'up')) {
            return $next($request);
        }

        try {
            if (! Schema::hasTable('employee_evaluations')) {
                return $next($request);
            }

            $this->syncWithHrdIfNeeded($employeeId);

            $pending = EmployeeEvaluation::pendingForEmployee($employeeId)->get();
        } catch (\Throwable $e) {
            return $next($request);
        }

        if ($pending->isEmpty()) {
            return $next($request);
        }

        View::share('pendingHrdEvaluations', $pending);

        // Allow submitting the acknowledge endpoint itself
        if ($request->routeIs('employee-evaluations.acknowledge')) {
            return $next($request);
        }

        // Block any state-changing actions or JSON/AJAX feature calls while unacknowledged
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Harap baca dan tekan "Paham & Setuju" pada hasil pembinaan mandiri dari HRD terlebih dahulu.',
                ], 403);
            }

            return redirect()->route('dashboard')->with(
                'error',
                'Harap baca dan tekan "Paham & Setuju" pada informasi hasil pembinaan HRD sebelum mengakses fitur apapun.'
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Harap setujui informasi pembinaan HRD terlebih dahulu.',
            ], 403);
        }

        return $next($request);
    }

    protected function syncWithHrdIfNeeded(int $employeeId): void
    {
        $hrdUrl = Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));
        $token = config('app.hrd_api_token');
        if (empty($hrdUrl) || empty($token)) {
            return;
        }

        // Retry any pending acknowledgement that hasn't reached HRD yet
        $unsyncedAcks = EmployeeEvaluation::where('employee_id', $employeeId)
            ->whereNotNull('acknowledged_at')
            ->whereNull('synced_back_at')
            ->get();

        foreach ($unsyncedAcks as $ackEv) {
            try {
                $res = Http::timeout(2)->withHeaders([
                    'X-API-TOKEN' => $token,
                    'Accept' => 'application/json',
                ])->post(rtrim($hrdUrl, '/') . '/api/employee-evaluations/acknowledge', [
                    'school_unit_id' => config('app.school_unit_id'),
                    'hrd_evaluation_id' => $ackEv->hrd_evaluation_id,
                    'employee_id' => (int) $ackEv->employee_id,
                    'acknowledged_at' => $ackEv->acknowledged_at?->toIso8601String(),
                    'acknowledged_by_name' => $ackEv->acknowledged_by_name,
                ]);
                if ($res->successful()) {
                    $ackEv->forceFill(['synced_back_at' => now()])->saveQuietly();
                }
            } catch (\Throwable $e) {
                // Retry next sync cycle
            }
        }

        $cacheKey = 'emp_eval_sync_' . $employeeId;
        if (Cache::has($cacheKey)) {
            return;
        }

        try {
            $res = Http::timeout(2)->withHeaders([
                'X-API-TOKEN' => $token,
                'Accept' => 'application/json',
            ])->get(rtrim($hrdUrl, '/') . '/api/employee-evaluations', [
                'school_unit_id' => config('app.school_unit_id'),
                'unit_id' => strtolower((string) config('app.school_unit', '')),
                'employee_id' => $employeeId,
            ]);

            if ($res->successful()) {
                $rows = $res->json('data') ?? [];
                $remoteIds = [];
                foreach ($rows as $row) {
                    if (empty($row['hrd_evaluation_id'])) {
                        continue;
                    }
                    $remoteId = (int) $row['hrd_evaluation_id'];
                    $remoteIds[] = $remoteId;

                    $existing = EmployeeEvaluation::where('hrd_evaluation_id', $remoteId)->first();
                    $attrs = [
                        'employee_id' => $employeeId,
                        'employee_email' => $row['employee_email'] ?? null,
                        'evaluation_date' => $row['evaluation_date'] ?? now()->toDateString(),
                        'case_title' => $row['case_title'] ?? '-',
                        'evaluation_result' => $row['evaluation_result'] ?? '-',
                        'follow_up' => $row['follow_up'] ?? '-',
                        'status' => $row['status'] ?? EmployeeEvaluation::STATUS_MONITORING,
                        'creator_name' => $row['creator_name'] ?? 'HRD',
                    ];

                    if (! empty($row['acknowledged_at'])) {
                        $attrs['acknowledged_at'] = $row['acknowledged_at'];
                        $attrs['acknowledged_by_name'] = $row['acknowledged_by_name'] ?? null;
                        $attrs['synced_back_at'] = now();
                    } elseif ($existing && $existing->acknowledged_at && $existing->synced_back_at) {
                        // HRD explicitly reset acknowledgement to require re-consent
                        $attrs['acknowledged_at'] = null;
                        $attrs['acknowledged_by_user_id'] = null;
                        $attrs['acknowledged_by_name'] = null;
                        $attrs['synced_back_at'] = null;
                    }

                    EmployeeEvaluation::updateOrCreate(
                        ['hrd_evaluation_id' => $remoteId],
                        $attrs
                    );
                }

                // Prune records deleted on HRD
                EmployeeEvaluation::where('employee_id', $employeeId)
                    ->whereNotIn('hrd_evaluation_id', $remoteIds)
                    ->delete();

                Cache::put($cacheKey, true, 120);
            }
        } catch (\Throwable $e) {
            // Silent fallback to local table
        }
    }
}
