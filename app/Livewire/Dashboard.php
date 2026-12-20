<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\Attachment;
use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use Carbon\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
    public $duplicate, $workflow, $retention, $due_date, $all_files;
    public $pendingWorkflows = 0, $overdueTasks = 0, $totalStorage = '0 B', $activePublicLinks = 0;
    public $recentActivities = [];

    public function mount()
    {
        $this->duplicate = Activity::where('activity', 'like', '%Duplicated%')->count();
        $this->pendingWorkflows = WorkflowInstance::where('status', 'in_progress')->count();
        $this->workflow = $this->pendingWorkflows
            + File::where('approval_status', 'Waiting Approval')->count()
            + Folder::where('approval_status', 'Waiting Approval')->count();

        $this->overdueTasks = WorkflowTask::where('status', 'pending')
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();

        $expirationDate = Carbon::today()->addDays(30);

        $this->retention = File::whereNotNull('active_until')
            ->where('active_until', '<', $expirationDate)
            ->count();
        $this->due_date = File::whereNotNull('due_date')
            ->where('due_date', '<', $expirationDate)
            ->count();

        $this->all_files = File::count();
        $totalBytes = (int) Attachment::sum('file_size');
        $this->totalStorage = function_exists('bytesToHuman') ? bytesToHuman($totalBytes) : ($totalBytes . ' B');
        $this->activePublicLinks = FileShare::where('by_link', true)->whereNull('revoked_at')->count();
        $this->recentActivities = Activity::orderByDesc('created_at')->limit(10)->get();
    }

    public function render()
    {
        return view('livewire.dashboard');
    }
}
