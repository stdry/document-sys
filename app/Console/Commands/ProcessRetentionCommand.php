<?php

namespace App\Console\Commands;

use App\Models\File;
use App\Models\Folder;
use App\Services\AuditService;
use Illuminate\Console\Command;

class ProcessRetentionCommand extends Command
{
    protected $signature = 'docsys:process-retention {--dry-run : List expired items without moving them}';
    protected $description = 'Move expired retention files and folders to the recycle bin and log audit events.';

    public function handle(AuditService $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $files = File::whereNotNull('active_until')->where('active_until', '<=', now())->get();
        $folders = Folder::whereNotNull('active_until')->where('active_until', '<=', now())->get();

        foreach ($files as $file) {
            if (! $dryRun) {
                $file->delete();
                $audit->log("Retention policy moved file {$file->name} to recycle bin", [
                    'event_type' => 'retention.file_deleted',
                    'subject' => $file,
                    'file_id' => $file->id,
                ]);
            }
        }

        foreach ($folders as $folder) {
            if (! $dryRun) {
                $folder->delete();
                $audit->log("Retention policy moved folder {$folder->name} to recycle bin", [
                    'event_type' => 'retention.folder_deleted',
                    'subject' => $folder,
                    'folder_id' => $folder->id,
                ]);
            }
        }

        $this->info(sprintf(
            '%s %d file(s) and %d folder(s).',
            $dryRun ? 'Would archive' : 'Archived',
            $files->count(),
            $folders->count()
        ));

        return self::SUCCESS;
    }
}
