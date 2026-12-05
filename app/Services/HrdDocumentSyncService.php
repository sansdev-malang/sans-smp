<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HrdDocumentSyncService
{
    public static bool $skipCentralSync = false;

    protected function resolveUnitId(): int
    {
        $code = strtolower((string) config('app.school_unit', 'sd'));

        return [
            'paud' => 1,
            'sd' => 2,
            'smp' => 3,
        ][$code] ?? 2;
    }

    public function pushDocumentToHrd(Employee $employee, string $category, array $meta, ?string $absoluteFilePath = null): bool
    {
        if (static::$skipCentralSync) {
            return false;
        }

        try {
            $hrdUrl = Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));
            if (! $hrdUrl) {
                return false;
            }

            $fields = array_merge([
                'school_unit_id' => (string) $this->resolveUnitId(),
                'employee_id' => (string) $employee->id,
                'employee_email' => (string) ($employee->email ?? ''),
                'category' => $category,
            ], array_map(fn ($v) => is_null($v) ? '' : (string) $v, $meta));

            $pending = Http::timeout(15)->withHeaders([
                'X-API-TOKEN' => config('app.hrd_api_token'),
                'Accept' => 'application/json',
            ]);

            if ($absoluteFilePath && is_file($absoluteFilePath)) {
                $stream = fopen($absoluteFilePath, 'r');
                $filename = ($meta['original_filename'] ?? '') ?: basename($absoluteFilePath);
                $response = $pending->attach('file', $stream, $filename)
                    ->post(rtrim($hrdUrl, '/') . '/api/sync/employee-document', $fields);
            } else {
                $response = $pending->post(rtrim($hrdUrl, '/') . '/api/sync/employee-document', $fields);
            }

            if ($response->successful()) {
                return true;
            }

            Log::warning("Gagal sync dokumen pegawai ke HRD Pusat: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error pushDocumentToHrd: " . $e->getMessage());
        }

        return false;
    }

    public function deleteDocumentFromHrd(Employee $employee, string $category, ?string $syncUuid = null, ?string $level = null): bool
    {
        if (static::$skipCentralSync) {
            return false;
        }

        try {
            $hrdUrl = Setting::get('hrd_api_url', config('app.hrd_url', 'http://sans-hrd.test'));
            if (! $hrdUrl) {
                return false;
            }

            $response = Http::timeout(10)->withHeaders([
                'X-API-TOKEN' => config('app.hrd_api_token'),
                'Accept' => 'application/json',
            ])->post(rtrim($hrdUrl, '/') . '/api/sync/employee-document/delete', [
                'school_unit_id' => $this->resolveUnitId(),
                'employee_id' => $employee->id,
                'category' => $category,
                'sync_uuid' => $syncUuid,
                'level' => $level,
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning("Gagal hapus dokumen pegawai di HRD Pusat: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error deleteDocumentFromHrd: " . $e->getMessage());
        }

        return false;
    }
}
