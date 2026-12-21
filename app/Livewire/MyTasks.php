<?php

namespace App\Livewire;

use App\Models\WorkflowTask;
use App\Services\WorkflowService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MyTasks extends Component
{
    public string $tab = 'pending';
    public string $comment = '';
    public $pendingTasks = [];
    public $completedTasks = [];

    public function mount(): void
    {
        abort_unless(Auth::check(), 403);
        $this->loadTasks();
    }

    public function loadTasks(): void
    {
        $user = Auth::user();
        $base = WorkflowTask::with(['instance.file', 'instance.template']);
        if (! $user->hasRole('admin')) {
            $base->where(function ($q) use ($user) {
                $q->where('assignee_id', $user->id)
                    ->orWhere('assignee_email', $user->email);
            });
        }

        $this->pendingTasks = (clone $base)
            ->where('status', 'pending')
            ->orderBy('due_at')
            ->get();

        $this->completedTasks = (clone $base)
            ->whereIn('status', ['approved', 'rejected', 'acknowledged'])
            ->orderByDesc('decided_at')
            ->get();
    }

    public function decide(string $taskId, string $decision): void
    {
        $user = Auth::user();
        $query = WorkflowTask::where('status', 'pending');
        if (! $user->hasRole('admin')) {
            $query->where(function ($q) use ($user) {
                $q->where('assignee_id', $user->id)
                    ->orWhere('assignee_email', $user->email);
            });
        }
        $task = $query->findOrFail($taskId);

        app(WorkflowService::class)->decideTask($task, $user, $decision, $this->comment ?: null);
        $this->comment = '';
        $this->loadTasks();
        session()->flash('success', "Task marked as {$decision}.");
    }

    public function render()
    {
        return view('livewire.my-tasks');
    }
}
