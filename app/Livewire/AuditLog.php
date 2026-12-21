<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\User;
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
    public string $filterQuery = '';
    public string $filterDateFrom = '';
    public string $filterDateTo = '';
    public string $filterUser = '';
    public $users = [];

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('audit.view'), 403);
        $this->curent_link = Request::url() . (request()->uuid ? '?uuid=' . request()->uuid : '');
        $this->users = User::orderBy('name')->get(['id', 'name', 'email']);
        $this->applyFilters();
    }

    public function applyFilters(): void
    {
        $this->logs = $this->filteredQuery()->limit(500)->get();
    }

    protected function filteredQuery()
    {
        $query = Activity::with('createdBy')->orderBy('created_at', 'DESC');

        if (trim($this->filterQuery) !== '') {
            $q = trim($this->filterQuery);
            $query->where('activity', 'like', "%{$q}%");
        }
        if ($this->filterDateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->filterDateFrom);
        }
        if ($this->filterDateTo !== '') {
            $query->whereDate('created_at', '<=', $this->filterDateTo);
        }
        if ($this->filterUser !== '') {
            $query->where('created_by', $this->filterUser);
        }

        return $query;
    }

    public function resetFilters(): void
    {
        $this->filterQuery = '';
        $this->filterDateFrom = '';
        $this->filterDateTo = '';
        $this->filterUser = '';
        $this->applyFilters();
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::check() && Auth::user()->can('audit.view'), 403);

        $rows = $this->filteredQuery()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Timestamp', 'User', 'Actor ID', 'File ID', 'Folder ID', 'Activity']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id,
                    optional($row->created_at)->toDateTimeString(),
                    $row->createdBy?->name ? ($row->createdBy->name . ' <' . $row->createdBy->email . '>') : ($row->createdBy?->email ?? ''),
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
