<?php

namespace App\Livewire;

use App\Models\Activity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLog extends Component
{
    use LivewireAlert;

    public $logs;
    public $curent_link;

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('audit.view'), 403);
        $this->curent_link = Request::url() . (request()->uuid ? '?uuid=' . request()->uuid : '');
        $this->logs = Activity::orderBy('created_at', 'DESC')->limit(500)->get();
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::check() && Auth::user()->can('audit.view'), 403);

        $rows = Activity::orderBy('created_at', 'DESC')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Timestamp', 'Actor ID', 'File ID', 'Folder ID', 'Activity']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id,
                    optional($row->created_at)->toDateTimeString(),
                    $row->created_by ?? $row->user_id,
                    $row->file_id,
                    $row->folder_id,
                    strip_tags((string) $row->activity),
                ]);
            }
            fclose($out);
        }, 'docsys-audit-log-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render()
    {
        return view('livewire.audit-log');
    }
}
