<?php

namespace App\Http\Controllers;

use App\Models\EmployeeEvaluation;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmployeeEvaluationController extends Controller
{
    public function acknowledge(Request $request, EmployeeEvaluation $evaluation)
    {
        $user = auth()->user();
        if (! $user || ! $user->employee_id || (int) $evaluation->employee_id !== (int) $user->employee_id) {
            abort(403, 'Anda tidak berhak menyetujui catatan pembinaan ini.');
        }

        if (! $evaluation->acknowledged_at) {
            $evaluation->update([
                'acknowledged_at' => now(),
                'acknowledged_by_user_id' => $user->id,
                'acknowledged_by_name' => $user->name,
            ]);
        }

        Cache::forget('emp_eval_sync_' . $user->employee_id);

        // Push acknowledgement back to HRD
        $hrdUrl = Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));
        try {
            $response = Http::timeout(6)->withHeaders([
                'X-API-TOKEN' => config('app.hrd_api_token'),
                'Accept' => 'application/json',
            ])->post(rtrim($hrdUrl, '/') . '/api/employee-evaluations/acknowledge', [
                'school_unit_id' => config('app.school_unit_id'),
                'hrd_evaluation_id' => $evaluation->hrd_evaluation_id,
                'employee_id' => (int) $evaluation->employee_id,
                'acknowledged_at' => $evaluation->acknowledged_at?->toIso8601String(),
                'acknowledged_by_name' => $evaluation->acknowledged_by_name ?: $user->name,
            ]);

            if ($response->successful()) {
                $evaluation->forceFill(['synced_back_at' => now()])->saveQuietly();
            } else {
                Log::warning("Failed syncing evaluation #{$evaluation->id} acknowledgement to HRD (HTTP {$response->status()}): " . $response->body());
            }
        } catch (\Throwable $e) {
            Log::warning("Failed syncing evaluation #{$evaluation->id} acknowledgement to HRD: " . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Konfirmasi Paham & Setuju berhasil dicatat.',
            ]);
        }

        return redirect()->back()->with('success', 'Konfirmasi Paham & Setuju telah dicatat.');
    }
}
