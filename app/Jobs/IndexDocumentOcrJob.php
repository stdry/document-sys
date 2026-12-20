<?php

namespace App\Jobs;

use App\Models\File;
use App\Services\DocumentStorageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IndexDocumentOcrJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $fileId)
    {
    }

    public function handle(DocumentStorageService $storage): void
    {
        $file = File::with('attachment')->find($this->fileId);
        if (! $file) {
            return;
        }

        $file->forceFill(['ocr_status' => 'processing', 'ocr_error' => null])->save();

        try {
            $path = $storage->resolveFilePath($file);
            if (! $path || ! is_file($path)) {
                $file->forceFill([
                    'ocr_status' => 'failed',
                    'ocr_error' => 'Source file not found.',
                ])->save();
                return;
            }

            $ext = strtolower((string) ($file->attachment->file_type ?? pathinfo($path, PATHINFO_EXTENSION)));
            $extracted = '';

            if (in_array($ext, ['txt', 'csv', 'md', 'json', 'xml', 'log'], true)) {
                $extracted = (string) @file_get_contents($path);
            } elseif (in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                // Attempt optional local OCR/pdftotext when available; fail gracefully otherwise.
                if ($ext === 'pdf' && function_exists('shell_exec') && trim((string) @shell_exec('command -v pdftotext')) !== '') {
                    $extracted = (string) @shell_exec('pdftotext ' . escapeshellarg($path) . ' -');
                } elseif (class_exists(\Alimranahmed\LaraOCR\Services\OcrAbstract::class) && app()->bound(\Alimranahmed\LaraOCR\Services\OcrAbstract::class)) {
                    $ocr = app()->make(\Alimranahmed\LaraOCR\Services\OcrAbstract::class);
                    $extracted = (string) $ocr->scan($path);
                } else {
                    $file->forceFill([
                        'ocr_status' => 'unsupported',
                        'ocr_error' => 'No OCR/PDF text extractor configured for .' . $ext,
                    ])->save();
                    return;
                }
            } else {
                $file->forceFill([
                    'ocr_status' => 'unsupported',
                    'ocr_error' => 'Indexing not supported for .' . $ext,
                ])->save();
                return;
            }

            $file->forceFill([
                'ocr_status' => 'completed',
                'ocr_text' => mb_substr(trim($extracted), 0, 500000),
                'ocr_indexed_at' => now(),
                'ocr_error' => null,
            ])->save();
        } catch (\Throwable $e) {
            $file->forceFill([
                'ocr_status' => 'failed',
                'ocr_error' => mb_substr($e->getMessage(), 0, 1000),
            ])->save();
        }
    }
}
