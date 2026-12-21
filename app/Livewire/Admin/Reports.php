<?php

namespace App\Livewire\Admin;

use App\Models\Attachment;
use App\Models\File;
use App\Models\Folder;
use App\Models\GlobalSetting;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Component
{
    public int $totalFiles = 0;
    public int $totalFolders = 0;
    public string $storageUsed = '0 B';
    public string $storageQuota = '10 GB';
    public array $folderBreakdown = [];

    public function mount(): void
    {
        abort_unless(Auth::check() && (Auth::user()->can('audit.view') || Auth::user()->hasRole('admin')), 403);

        $this->totalFiles = File::count();
        $this->totalFolders = Folder::count();
        $usedBytes = (int) Attachment::sum('file_size');
        $quotaBytes = (int) (GlobalSetting::where('name', 'storage_quota_bytes')->value('value') ?: (10 * 1024 * 1024 * 1024));

        $this->storageUsed = function_exists('bytesToHuman') ? bytesToHuman($usedBytes) : ($usedBytes . ' B');
        $this->storageQuota = function_exists('bytesToHuman') ? bytesToHuman($quotaBytes) : ($quotaBytes . ' B');

        $this->folderBreakdown = Folder::withCount('files')
            ->orderByDesc('files_count')
            ->limit(25)
            ->get(['id', 'name'])
            ->map(fn (Folder $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'files_count' => $f->files_count,
            ])
            ->toArray();
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::check() && (Auth::user()->can('audit.view') || Auth::user()->hasRole('admin')), 403);

        $rows = File::with(['folder', 'attachment', 'createdBy'])->orderByDesc('updated_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Document Number', 'Folder', 'Type', 'Size (bytes)', 'Owner', 'Status', 'Updated At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->name,
                    $row->document_number,
                    $row->folder->name ?? 'Root',
                    $row->attachment->file_type ?? '',
                    $row->attachment->file_size ?? 0,
                    $row->createdBy->name ?? '',
                    $row->approval_status ?: $row->status,
                    optional($row->updated_at)->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'docsys-report-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.reports');
    }
}
