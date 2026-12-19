<?php

namespace App\Jobs;

use App\Models\Attachment;
use App\Models\File;
use App\Services\DocumentStorageService;
use App\Services\PreviewService;
use ConvertApi\ConvertApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ConvertPreviewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $fileId,
        public string $attachmentId
    ) {
    }

    public function handle(DocumentStorageService $storage, PreviewService $previewService): void
    {
        $file = File::find($this->fileId);
        $attachment = Attachment::find($this->attachmentId);
        if (! $file || ! $attachment) {
            return;
        }

        $source = $storage->resolveAttachmentPath($attachment);
        if (! $source) {
            return;
        }

        $target = $previewService->convertedPreviewPath($file, $attachment);
        if (is_file($target)) {
            return;
        }

        $secret = config('services.convertapi.secret');
        if (! $secret) {
            return;
        }

        $dir = dirname($target);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        ConvertApi::setApiCredentials($secret);
        $result = ConvertApi::convert('pdf', ['File' => $source], $attachment->file_type);
        $result->getFile()->save($target);
    }
}
