<?php

namespace App\Services;

use App\Jobs\ConvertPreviewJob;
use App\Models\Attachment;
use App\Models\File;
use Illuminate\Support\Facades\Queue;

class PreviewService
{
    public const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'];
    public const PDF_EXTS = ['pdf'];
    public const TEXT_EXTS = ['txt', 'csv', 'json', 'xml', 'md', 'log'];
    public const OFFICE_EXTS = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp'];

    public function __construct(private DocumentStorageService $storage)
    {
    }

    public function classify(?string $extension): string
    {
        $ext = strtolower(trim((string) $extension));

        if (in_array($ext, self::PDF_EXTS, true)) {
            return 'pdf';
        }
        if (in_array($ext, self::IMAGE_EXTS, true)) {
            return 'image';
        }
        if (in_array($ext, self::TEXT_EXTS, true)) {
            return 'text';
        }
        if (in_array($ext, self::OFFICE_EXTS, true)) {
            return 'office';
        }

        return 'unsupported';
    }

    public function findLibreOfficeBinary(): ?string
    {
        if (! function_exists('shell_exec')) {
            return null;
        }

        foreach (['soffice', 'libreoffice'] as $bin) {
            $path = trim((string) @shell_exec('command -v ' . $bin));
            if ($path !== '' && is_executable($path)) {
                return $path;
            }
        }

        $macPath = '/Applications/LibreOffice.app/Contents/MacOS/soffice';
        return is_executable($macPath) ? $macPath : null;
    }

    public function convertedPreviewPath(File $file, Attachment $attachment): string
    {
        return storage_path('app/public/previews/' . $file->id . '/' . $attachment->id . '.pdf');
    }

    public function resolvePreview(File $file, ?Attachment $attachment = null, bool $dispatchConversion = true): array
    {
        $attachment ??= $file->attachment;
        $ext = strtolower((string) ($attachment->file_type ?? pathinfo((string) $file->name, PATHINFO_EXTENSION)));
        $type = $this->classify($ext);
        $sourcePath = $attachment ? $this->storage->resolveAttachmentPath($attachment) : $this->storage->resolveFilePath($file);

        if (! $sourcePath) {
            return [
                'type' => 'missing',
                'path' => null,
                'ext' => $ext,
                'fallback_download' => false,
                'converting' => false,
            ];
        }

        if ($type === 'office' && $attachment) {
            $converted = $this->convertedPreviewPath($file, $attachment);
            if (is_file($converted)) {
                return [
                    'type' => 'pdf',
                    'path' => $converted,
                    'ext' => 'pdf',
                    'fallback_download' => false,
                    'converting' => false,
                ];
            }

            $canConvert = $this->findLibreOfficeBinary() !== null || ! empty(config('services.convertapi.secret'));
            if ($dispatchConversion && $canConvert) {
                Queue::push(new ConvertPreviewJob((string) $file->id, (string) $attachment->id));
            }

            return [
                'type' => 'office',
                'path' => null,
                'ext' => $ext,
                'fallback_download' => true,
                'converting' => $canConvert,
            ];
        }

        if ($type === 'unsupported') {
            return [
                'type' => 'unsupported',
                'path' => null,
                'ext' => $ext,
                'fallback_download' => true,
                'converting' => false,
            ];
        }

        return [
            'type' => $type,
            'path' => $sourcePath,
            'ext' => $ext,
            'fallback_download' => false,
            'converting' => false,
        ];
    }
}
