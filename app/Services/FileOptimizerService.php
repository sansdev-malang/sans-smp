<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileOptimizerService
{
    /**
     * Maximum width or height for document / photo scans.
     */
    protected const MAX_DIMENSION = 1600;

    /**
     * WebP / JPEG compression quality (0 - 100).
     */
    protected const QUALITY = 80;

    /**
     * Validation rules for "other" employee documents (images compressed seamlessly, PDFs capped at 10MB).
     *
     * @return array<int, mixed>
     */
    public static function otherDocumentFileRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png,webp',
            'extensions:pdf,jpg,jpeg,png,webp',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }
                $mime = strtolower((string) $value->getMimeType());
                $ext = strtolower((string) ($value->getClientOriginalExtension() ?: $value->extension()));
                $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                if ($isImage) {
                    return;
                }
                if ($value->getSize() > 10 * 1024 * 1024) {
                    $fail('Ukuran file PDF maksimal 10 MB.');
                }
            },
        ];
    }

    /**
     * Optimize and store an uploaded file (Image or PDF).
     *
     * @param UploadedFile $file
     * @param string $directory (relative to disk 'public')
     * @param string|null $prefix
     * @return string Public URL path (e.g., /storage/students/documents/abc.webp)
     */
    public function optimizeAndStore(UploadedFile $file, string $directory = 'students/documents', ?string $prefix = null): string
    {
        $mime = strtolower($file->getMimeType());
        $isImage = str_starts_with($mime, 'image/') && !str_contains($mime, 'svg');

        $storageDisk = Storage::disk('public');
        $cleanDir = trim($directory, '/');
        
        // Ensure directory exists
        if (!$storageDisk->exists($cleanDir)) {
            $storageDisk->makeDirectory($cleanDir);
        }

        $baseName = ($prefix ? Str::slug($prefix) . '_' : '') . time() . '_' . Str::random(8);

        if ($isImage && extension_loaded('gd')) {
            $filename = $baseName . '.webp';
            $targetPath = storage_path('app/public/' . $cleanDir . '/' . $filename);

            $this->compressImageToWebp($file->getRealPath(), $targetPath, $mime);

            return '/storage/' . $cleanDir . '/' . $filename;
        }

        // PDF or non-GD fallback: store directly with strict extension whitelist
        $candidateExt = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension()));
        $safeAllowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];
        $extension = in_array($candidateExt, $safeAllowed, true) ? $candidateExt : ($mime === 'application/pdf' ? 'pdf' : 'bin');
        $filename = $baseName . '.' . $extension;
        $file->storeAs($cleanDir, $filename, 'public');

        return '/storage/' . $cleanDir . '/' . $filename;
    }

    /**
     * Optimize and store an uploaded file returning relative path to disk 'public' (e.g., students/documents/abc.webp).
     */
    public function optimizeAndStoreRelative(UploadedFile $file, string $directory = 'students/documents', ?string $prefix = null): string
    {
        $url = $this->optimizeAndStore($file, $directory, $prefix);
        return ltrim(str_replace('/storage/', '', $url), '/');
    }

    /**
     * Compress and downscale image using GD, saving as WebP.
     */
    protected function compressImageToWebp(string $sourcePath, string $destPath, string $mime): void
    {
        $raw = file_get_contents($sourcePath);
        if ($raw === false) {
            throw new \RuntimeException("Gagal membaca file gambar sumber.");
        }

        $img = @imagecreatefromstring($raw);
        if (!$img) {
            // Fallback: copy file directly if GD fails to decode
            copy($sourcePath, $destPath);
            return;
        }

        // Handle EXIF orientation if JPEG
        if (function_exists('exif_read_data') && ($mime === 'image/jpeg' || $mime === 'image/jpg')) {
            try {
                $exif = @exif_read_data($sourcePath);
                if (!empty($exif['Orientation'])) {
                    $img = match ($exif['Orientation']) {
                        3 => imagerotate($img, 180, 0),
                        6 => imagerotate($img, -90, 0),
                        8 => imagerotate($img, 90, 0),
                        default => $img,
                    };
                }
            } catch (\Throwable $e) {
                // Ignore EXIF read errors
            }
        }

        $origW = imagesx($img);
        $origH = imagesy($img);

        // Calculate proportional scale
        $scale = 1.0;
        if ($origW > self::MAX_DIMENSION || $origH > self::MAX_DIMENSION) {
            $scale = min(self::MAX_DIMENSION / $origW, self::MAX_DIMENSION / $origH);
        }

        $newW = max(1, (int)round($origW * $scale));
        $newH = max(1, (int)round($origH * $scale));

        $resized = imagecreatetruecolor($newW, $newH);

        // Preserve alpha transparency for PNG/WebP
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
        imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
        imagealphablending($resized, true);

        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        // Output as WebP
        if (function_exists('imagewebp')) {
            imagewebp($resized, $destPath, self::QUALITY);
        } else {
            imagejpeg($resized, $destPath, self::QUALITY);
        }

        imagedestroy($img);
        imagedestroy($resized);
    }

    /**
     * Delete previous file if stored locally in public disk.
     */
    public function deleteIfStoredLocally(?string $publicUrl): void
    {
        if (empty($publicUrl)) return;

        if (str_starts_with($publicUrl, '/storage/')) {
            $relativePath = substr($publicUrl, strlen('/storage/'));
            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }
    }

    /**
     * Optimize and store an uploaded document returning metadata (Image -> WebP, PDF -> optional Ghostscript).
     *
     * @return array{path: string, mime_type: string, file_size: int, original_filename: string, compressed: bool}
     */
    public function optimizeAndStoreDocument(UploadedFile $file, string $directory, ?string $prefix = null): array
    {
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $isImage = str_starts_with($mime, 'image/') && ! str_contains($mime, 'svg');
        $isPdf = $mime === 'application/pdf' || $ext === 'pdf';

        $disk = Storage::disk('public');
        $cleanDir = trim($directory, '/');
        if (! $disk->exists($cleanDir)) {
            $disk->makeDirectory($cleanDir);
        }

        $baseName = ($prefix ? Str::slug($prefix) . '_' : '') . time() . '_' . Str::random(8);
        $compressed = false;

        if ($isImage && extension_loaded('gd')) {
            $outExt = function_exists('imagewebp') ? 'webp' : 'jpg';
            $filename = $baseName . '.' . $outExt;
            $targetPath = $disk->path($cleanDir . '/' . $filename);
            $this->compressImageToWebp($file->getRealPath(), $targetPath, $mime);
            $compressed = true;

            return [
                'path' => $cleanDir . '/' . $filename,
                'mime_type' => $outExt === 'webp' ? 'image/webp' : 'image/jpeg',
                'file_size' => (int) (@filesize($targetPath) ?: $file->getSize()),
                'original_filename' => $file->getClientOriginalName(),
                'compressed' => $compressed,
            ];
        }

        $extension = $ext ?: ($isPdf ? 'pdf' : 'bin');
        $filename = $baseName . '.' . $extension;
        $relativePath = $cleanDir . '/' . $filename;
        $file->storeAs($cleanDir, $filename, 'public');
        $fullPath = $disk->path($relativePath);

        if ($isPdf) {
            $compressed = $this->compressPdfInPlace($fullPath);
        }

        return [
            'path' => $relativePath,
            'mime_type' => $isPdf ? 'application/pdf' : ($file->getClientMimeType() ?: 'application/octet-stream'),
            'file_size' => (int) (@filesize($fullPath) ?: $file->getSize()),
            'original_filename' => $file->getClientOriginalName(),
            'compressed' => $compressed,
        ];
    }

    public function compressPdfInPlace(string $absolutePath): bool
    {
        if (! is_file($absolutePath) || ! function_exists('exec')) {
            return false;
        }

        $origSize = @filesize($absolutePath);
        if (! $origSize || $origSize < 150 * 1024) {
            return false;
        }

        $gsBinary = $this->detectGhostscriptBinary();
        if (! $gsBinary) {
            return false;
        }

        $tempOut = $absolutePath . '.opt.pdf';
        $cmd = escapeshellarg($gsBinary)
            . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook'
            . ' -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($tempOut)
            . ' ' . escapeshellarg($absolutePath);

        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);

        if ($exitCode === 0 && is_file($tempOut)) {
            $newSize = @filesize($tempOut);
            if ($newSize && $newSize < $origSize * 0.95) {
                @rename($tempOut, $absolutePath);
                return true;
            }
            @unlink($tempOut);
        }

        return false;
    }

    protected function detectGhostscriptBinary(): ?string
    {
        foreach (['gs', 'gswin64c', 'gswin32c'] as $bin) {
            $probeCmd = DIRECTORY_SEPARATOR === '\\'
                ? 'where ' . escapeshellarg($bin) . ' 2>NUL'
                : 'command -v ' . escapeshellarg($bin) . ' 2>/dev/null';
            $lines = [];
            $code = 1;
            @exec($probeCmd, $lines, $code);
            if ($code === 0 && ! empty($lines[0])) {
                return trim($lines[0]);
            }
        }

        return null;
    }
}
