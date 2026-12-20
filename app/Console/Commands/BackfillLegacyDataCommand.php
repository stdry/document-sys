<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Models\File;
use App\Models\FileShare;
use App\Models\Metadata;
use App\Services\ShareService;
use Illuminate\Console\Command;

class BackfillLegacyDataCommand extends Command
{
    protected $signature = 'docsys:backfill';
    protected $description = 'Backfill version numbers, current_attachment_id, share tokens, and metadata field_type for existing records.';

    public function handle(ShareService $shareService): int
    {
        $filesUpdated = 0;
        foreach (File::with('attachments')->get() as $file) {
            $attachments = $file->attachments()->orderBy('created_at')->get();
            if ($attachments->isEmpty()) {
                continue;
            }
            foreach ($attachments as $index => $att) {
                $isLatest = $index === ($attachments->count() - 1);
                Attachment::where('id', $att->id)->update([
                    'version_number' => $att->version_number ?: ($index + 1),
                    'is_current' => $isLatest,
                ]);
                if ($isLatest && ! $file->current_attachment_id) {
                    $file->forceFill(['current_attachment_id' => $att->id])->save();
                    $filesUpdated++;
                }
            }
        }

        $sharesUpdated = 0;
        foreach (FileShare::whereNull('token')->get() as $share) {
            $share->forceFill(['token' => $shareService->generateToken()])->save();
            $sharesUpdated++;
        }

        $metaUpdated = Metadata::whereNull('field_type')
            ->update(['field_type' => 'text', 'scope_type' => 'global']);

        $this->info("Backfill complete: {$filesUpdated} file(s), {$sharesUpdated} share(s), {$metaUpdated} metadata row(s).");

        return self::SUCCESS;
    }
}
