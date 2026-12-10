<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Display the settings form.
     */
    public function index()
    {
        return mobile_view('admin.settings');
    }

    /**
     * Update the system settings.
     */
    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:255',
            'unit_name' => 'required|string|max:255',
            'app_copyright' => 'nullable|string|max:255',
            'app_email' => 'nullable|email|max:255',
            'app_phone' => 'nullable|string|max:50',
            'app_address' => 'nullable|string|max:500',
            'app_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|extensions:jpeg,png,jpg,gif,webp|max:1024',
            'app_favicon' => 'nullable|file|mimes:ico,png,jpg,jpeg,webp|extensions:ico,png,jpg,jpeg,webp|max:1024',
            'hrd_api_url' => 'nullable|url|max:255',
            'hrd_api_token' => 'nullable|string|max:255',
            'spmb_api_url' => 'nullable|url|max:255',
            'spmb_api_token' => 'nullable|string|max:255',
            'spmb_webhook_secret' => 'nullable|string|max:255',
            'rapor_url' => 'nullable|url|max:255',
            'rapor_sso_secret' => 'nullable|string|max:255',
            'rapor_db_name' => 'nullable|string|max:255',
            'cbt_url' => 'nullable|url|max:255',
            'cbt_sso_secret' => 'nullable|string|max:255',
            'cbt_db_name' => 'nullable|string|max:255',
        ]);

        // Save text fields
        $fields = [
            'app_name',
            'unit_name',
            'app_copyright',
            'app_email',
            'app_phone',
            'app_address',
            'hrd_api_url',
            'hrd_api_token',
            'spmb_api_url',
            'spmb_api_token',
            'spmb_webhook_secret',
            'rapor_url',
            'rapor_sso_secret',
            'rapor_db_name',
            'cbt_url',
            'cbt_sso_secret',
            'cbt_db_name',
        ];

        foreach ($fields as $field) {
            Setting::set($field, $request->input($field));
        }

        // Handle logo upload
        if ($request->hasFile('app_logo')) {
            $oldLogo = Setting::get('app_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            $logoPath = $request->file('app_logo')->store('settings', 'public');
            Setting::set('app_logo', $logoPath);
        }

        // Handle favicon upload
        if ($request->hasFile('app_favicon')) {
            $oldFavicon = Setting::get('app_favicon');
            if ($oldFavicon && Storage::disk('public')->exists($oldFavicon)) {
                Storage::disk('public')->delete($oldFavicon);
            }
            $faviconPath = $request->file('app_favicon')->store('settings', 'public');
            Setting::set('app_favicon', $faviconPath);
        }

        // Sync PWA icons and manifest.json with current app logo and name
        $this->syncPwaIconsAndManifest();

        // Sinkronisasi 2-arah Logo & Profil Sekolah ke Portal Wali Murid (sans_parent)
        try {
            $currentLogo = Setting::get('app_logo');
            if ($request->hasFile('app_logo') && $currentLogo && Storage::disk('public')->exists($currentLogo)) {
                $destRoot = base_path('../sans-parent/storage/app/public');
                if (is_dir($destRoot)) {
                    $destPath = $destRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($currentLogo, '/'));
                    if (! is_dir(dirname($destPath))) {
                        @mkdir(dirname($destPath), 0775, true);
                    }
                    @copy(Storage::disk('public')->path($currentLogo), $destPath);
                }
            }

            $portalPayload = array_filter([
                'name' => $request->input('unit_name'),
                'address' => $request->input('app_address'),
                'phone' => $request->input('app_phone'),
                'email' => $request->input('app_email'),
                'logo_url' => $currentLogo ? ('/storage/' . ltrim($currentLogo, '/')) : null,
                'updated_at' => now(),
            ], fn ($v) => $v !== null && $v !== '');

            \Illuminate\Support\Facades\DB::connection('sans_parent')->table('school_units')
                ->where('slug', 'smp')
                ->update($portalPayload);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->back()->with('success', 'Pengaturan sistem berhasil diperbarui!');
    }

    /**
     * Synchronize PWA icons (192x192, 512x512, maskable) and manifest.json with current app settings.
     * Prioritizes app_favicon first, falling back to app_logo when missing or undecodable.
     */
    public function syncPwaIconsAndManifest(): void
    {
        try {
            $appName = Setting::get('app_name', config('app.name', 'SAANS SMP'));
            $iconDir = public_path('icons');

            if (!is_dir($iconDir)) {
                @mkdir($iconDir, 0775, true);
            }

            if (is_dir($iconDir) && !is_writable($iconDir)) {
                @chmod($iconDir, 0775);
            }

            $candidates = array_values(array_filter([
                Setting::get('app_favicon'),
                Setting::get('app_logo'),
            ]));

            $srcImg = null;
            foreach ($candidates as $relativePath) {
                if (Storage::disk('public')->exists($relativePath)) {
                    $srcImg = $this->createGdImageFromPath(Storage::disk('public')->path($relativePath));
                    if ($srcImg) {
                        break;
                    }
                }
            }

            if ($srcImg) {
                $srcW = imagesx($srcImg);
                $srcH = imagesy($srcImg);
                $sizes = [192, 512];

                foreach ($sizes as $size) {
                    // 1. Standard Icon (Any) - Transparent canvas
                    $destImg = imagecreatetruecolor($size, $size);
                    imagealphablending($destImg, false);
                    imagesavealpha($destImg, true);
                    $transparent = imagecolorallocatealpha($destImg, 255, 255, 255, 127);
                    imagefilledrectangle($destImg, 0, 0, $size, $size, $transparent);

                    $ratio = min($size / $srcW, $size / $srcH);
                    $dstW = (int)round($srcW * $ratio);
                    $dstH = (int)round($srcH * $ratio);
                    $dstX = (int)round(($size - $dstW) / 2);
                    $dstY = (int)round(($size - $dstH) / 2);

                    imagecopyresampled($destImg, $srcImg, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);
                    @imagepng($destImg, "$iconDir/icon-{$size}x{$size}.png", 9);
                    imagedestroy($destImg);

                    // 2. Maskable Icon - 80% safe zone with white background for Android adaptive icons
                    $maskImg = imagecreatetruecolor($size, $size);
                    $white = imagecolorallocate($maskImg, 255, 255, 255);
                    imagefilledrectangle($maskImg, 0, 0, $size, $size, $white);

                    $safeSize = (int)round($size * 0.80);
                    $maskRatio = min($safeSize / $srcW, $safeSize / $srcH);
                    $mDstW = (int)round($srcW * $maskRatio);
                    $mDstH = (int)round($srcH * $maskRatio);
                    $mDstX = (int)round(($size - $mDstW) / 2);
                    $mDstY = (int)round(($size - $mDstH) / 2);

                    imagecopyresampled($maskImg, $srcImg, $mDstX, $mDstY, 0, 0, $mDstW, $mDstH, $srcW, $srcH);
                    @imagepng($maskImg, "$iconDir/icon-maskable-{$size}x{$size}.png", 9);
                    imagedestroy($maskImg);
                }

                imagedestroy($srcImg);
            }

            // Update public/manifest.json
            $manifestPath = public_path('manifest.json');
            $version = time();
            $manifest = [
                'name' => $appName,
                'short_name' => $appName,
                'description' => "Sistem Informasi Manajemen Terpadu {$appName}",
                'start_url' => '/',
                'scope' => '/',
                'display' => 'standalone',
                'orientation' => 'portrait-primary',
                'background_color' => '#ffffff',
                'theme_color' => '#009846',
                'categories' => ['education', 'productivity', 'management'],
                'icons' => [
                    [
                        'src' => "/icons/icon-192x192.png?v={$version}",
                        'sizes' => '192x192',
                        'type' => 'image/png',
                        'purpose' => 'any'
                    ],
                    [
                        'src' => "/icons/icon-maskable-192x192.png?v={$version}",
                        'sizes' => '192x192',
                        'type' => 'image/png',
                        'purpose' => 'maskable'
                    ],
                    [
                        'src' => "/icons/icon-512x512.png?v={$version}",
                        'sizes' => '512x512',
                        'type' => 'image/png',
                        'purpose' => 'any'
                    ],
                    [
                        'src' => "/icons/icon-maskable-512x512.png?v={$version}",
                        'sizes' => '512x512',
                        'type' => 'image/png',
                        'purpose' => 'maskable'
                    ]
                ]
            ];

            @file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            // Bump Service Worker cache version so clients drop stale icon/manifest caches immediately
            $swPath = public_path('sw.js');
            if (is_file($swPath) && is_writable($swPath)) {
                $swContent = @file_get_contents($swPath);
                if (is_string($swContent) && $swContent !== '') {
                    $updatedSw = preg_replace(
                        "/const\\s+CACHE_NAME\\s*=\\s*'([^']+?)-v[^']+';/",
                        "const CACHE_NAME = '$1-v{$version}';",
                        $swContent,
                        1
                    );
                    if (is_string($updatedSw) && $updatedSw !== $swContent) {
                        @file_put_contents($swPath, $updatedSw);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal sinkronisasi PWA icons & manifest: " . $e->getMessage());
        }
    }

    /**
     * Decode an image file (including PNG payloads inside .ico containers) into a GD image resource.
     */
    private function createGdImageFromPath(string $fullPath): mixed
    {
        $imgData = @file_get_contents($fullPath);
        if (!$imgData) {
            return null;
        }

        $img = @imagecreatefromstring($imgData);
        if ($img) {
            return $img;
        }

        // Extract the highest-resolution embedded PNG frame from modern .ico containers
        $pngSig = "\x89PNG\r\n\x1a\n";
        if (strlen($imgData) >= 6 && str_contains($imgData, $pngSig)) {
            $bestImg = null;
            $bestPixels = 0;

            $header = @unpack('vreserved/vtype/vcount', substr($imgData, 0, 6));
            if ($header && ($header['reserved'] ?? null) === 0 && ($header['type'] ?? null) === 1 && ($header['count'] ?? 0) > 0 && ($header['count'] ?? 0) <= 64) {
                $count = (int) $header['count'];
                for ($i = 0; $i < $count; $i++) {
                    $entryOffset = 6 + ($i * 16);
                    if ($entryOffset + 16 > strlen($imgData)) {
                        break;
                    }
                    $entry = @unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbpp/Vsize/Voffset', substr($imgData, $entryOffset, 16));
                    if (!$entry) {
                        continue;
                    }
                    $slice = substr($imgData, (int) $entry['offset'], (int) $entry['size']);
                    if (str_starts_with($slice, $pngSig)) {
                        $candidate = @imagecreatefromstring($slice);
                        if ($candidate) {
                            $pixels = imagesx($candidate) * imagesy($candidate);
                            if ($pixels > $bestPixels) {
                                if ($bestImg) {
                                    imagedestroy($bestImg);
                                }
                                $bestImg = $candidate;
                                $bestPixels = $pixels;
                            } else {
                                imagedestroy($candidate);
                            }
                        }
                    }
                }
            }

            if ($bestImg) {
                return $bestImg;
            }

            $offset = strpos($imgData, $pngSig);
            if ($offset !== false) {
                return @imagecreatefromstring(substr($imgData, $offset)) ?: null;
            }
        }

        return null;
    }

    /**
     * AJAX Test SPMB API Connection
     */
    public function testSpmbConnection(\App\Services\SpmbIntegrationService $service)
    {
        $result = $service->testConnection();
        return response()->json($result);
    }

    /**
     * Test connection to SAANS Rapor database & system.
     */
    public function testRaporConnection(Request $request)
    {
        $raporUrl = $request->input('rapor_url') ?: Setting::get('rapor_url', env('SANS_RAPOR_URL', 'http://sans-rapor.test'));
        $raporDb = $request->input('rapor_db_name') ?: Setting::get('rapor_db_name', env('DB_RAPOR_DATABASE', 'sans-rapor'));
        $ssoSecret = $request->input('rapor_sso_secret') ?: Setting::get('rapor_sso_secret', env('SSO_SECRET_KEY', 'sans_rapor_secret_sso_key_2026'));

        $dbStatus = false;
        $dbError = null;

        try {
            $baseConfig = config('database.connections.sans_rapor') ?: config('database.connections.mysql');
            $baseConfig['database'] = $raporDb;
            config(['database.connections.sans_rapor' => $baseConfig]);
            \Illuminate\Support\Facades\DB::purge('sans_rapor');
            \Illuminate\Support\Facades\DB::connection('sans_rapor')->getPdo();
            $dbStatus = true;
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return response()->json([
            'success' => $dbStatus,
            'db_status' => $dbStatus,
            'db_name' => $raporDb,
            'db_error' => $dbError,
            'rapor_url' => $raporUrl,
            'message' => $dbStatus 
                ? "Koneksi ke Database SAANS Rapor ('{$raporDb}') berhasil terhubung!" 
                : "Gagal terhubung ke Database SAANS Rapor: {$dbError}",
        ]);
    }

    /**
     * Test connection to SAANS CBT database & system.
     */
    public function testCbtConnection(Request $request)
    {
        $cbtUrl = $request->input('cbt_url') ?: Setting::get('cbt_url', env('SANS_CBT_URL', 'http://sans-cbt.test'));
        $cbtDb = $request->input('cbt_db_name') ?: Setting::get('cbt_db_name', env('DB_CBT_DATABASE', 'sans-cbt'));
        $ssoSecret = $request->input('cbt_sso_secret') ?: Setting::get('cbt_sso_secret', env('SSO_CBT_SECRET_KEY', 'sans_cbt_secret_sso_key_2026'));

        $dbStatus = false;
        $dbError = null;

        try {
            $baseConfig = config('database.connections.sans_cbt') ?: config('database.connections.mysql');
            $baseConfig['database'] = $cbtDb;
            config(['database.connections.sans_cbt' => $baseConfig]);
            \Illuminate\Support\Facades\DB::purge('sans_cbt');
            \Illuminate\Support\Facades\DB::connection('sans_cbt')->getPdo();
            $dbStatus = true;
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return response()->json([
            'success' => $dbStatus,
            'db_status' => $dbStatus,
            'db_name' => $cbtDb,
            'db_error' => $dbError,
            'cbt_url' => $cbtUrl,
            'message' => $dbStatus 
                ? "Koneksi ke Database SAANS CBT ('{$cbtDb}') berhasil terhubung!" 
                : "Gagal terhubung ke Database SAANS CBT: {$dbError}",
        ]);
    }
}
