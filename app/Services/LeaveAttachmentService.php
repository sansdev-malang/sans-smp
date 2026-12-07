<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class LeaveAttachmentService
{
    /**
     * Validation rules for leave request attachments.
     * Image uploads are not size-capped at 2MB because client-side & Intervention Image compress them.
     *
     * @return array<int, mixed>
     */
    public static function validationRules(): array
    {
        return [
            'nullable',
            'file',
            'mimes:pdf,png,jpg,jpeg,webp,doc,docx',
            'extensions:pdf,png,jpg,jpeg,webp,doc,docx',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }

                $mime = strtolower((string) $value->getMimeType());
                $ext = strtolower((string) ($value->getClientOriginalExtension() ?: $value->extension()));
                $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);

                if ($isImage) {
                    return;
                }

                if ($value->getSize() > 5 * 1024 * 1024) {
                    $fail('Ukuran file dokumen (PDF/DOC/DOCX) maksimal 5MB.');
                }
            },
        ];
    }

    /**
     * Optimize and store a leave attachment (images are oriented, scaled down, and saved as WebP).
     */
    public static function store(UploadedFile $file, string $directory = 'attachments/leaves'): string
    {
        $cleanDir = trim($directory, '/');
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));
        $isImage = (str_starts_with($mime, 'image/') && ! str_contains($mime, 'svg'))
            || in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);

        if ($isImage && extension_loaded('gd')) {
            try {
                $manager = new ImageManager(new Driver());
                $image = $manager->decode($file);
                $image->orient();
                $image->scaleDown(width: 1200, height: 1200);

                $filename = $cleanDir . '/' . uniqid('leave_') . '.webp';
                $fullPath = storage_path('app/public/' . $filename);

                if (! is_dir(dirname($fullPath))) {
                    mkdir(dirname($fullPath), 0755, true);
                }

                $encoded = $image->encode(new WebpEncoder(quality: 80));
                file_put_contents($fullPath, (string) $encoded);

                return $filename;
            } catch (\Throwable $e) {
                // Fallback to standard storage if GD/Intervention fails on an edge-case image
            }
        }

        return $file->store($cleanDir, 'public');
    }
}
