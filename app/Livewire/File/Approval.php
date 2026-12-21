<?php

namespace App\Livewire\File;

use App\Models\File;
use App\Models\WorkflowTask;
use App\Services\WorkflowService;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class Approval extends Component
{
    use LivewireAlert;

    public $id;
    public $file;
    public $instance;
    public $tasks = [];
    public $myTask = null;
    public $comment = '';

    public function mount()
    {
        $this->file = File::with(['latestWorkflowInstance.tasks', 'latestWorkflowInstance.starter', 'folder'])->findOrFail($this->id);
        $this->loadState();
    }

    public function loadState(): void
    {
        $this->file->load(['latestWorkflowInstance.tasks', 'latestWorkflowInstance.starter', 'folder']);
        $this->instance = $this->file->latestWorkflowInstance;
        $this->tasks = $this->instance?->tasks ?? collect();
        $user = Auth::user();
        $this->myTask = $this->instance?->tasks
            ?->where('status', 'pending')
            ->first(function ($task) use ($user) {
                return ($task->assignee_id && (string) $task->assignee_id === (string) $user?->id)
                    || (strcasecmp((string) $task->assignee_email, (string) $user?->email) === 0);
            });
    }

    public function decide(string $decision): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $this->loadState();

        if (! $this->myTask) {
            session()->flash('error', 'Tidak ada task approval aktif untuk akun ini.');
            return;
        }

        try {
            app(WorkflowService::class)->decideTask($this->myTask, $user, $decision, $this->comment ?: null);
            $this->comment = '';
            $this->loadState();
            session()->flash('success', 'Keputusan approval berhasil disimpan.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.file.approval')->layout('livewire.layouts.public');
    }
}
