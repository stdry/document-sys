<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use App\Models\WorkflowTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WorkflowService
{
    public function __construct(private AuditService $audit)
    {
    }

    /**
     * @param  array<int, array{step_name?: string, assignee_id?: ?string, assignee_email?: ?string, action_type?: string, due_at?: ?string}>  $steps
     */
    public function startWorkflow(
        File $file,
        array $steps,
        ?User $starter = null,
        string $type = 'approval',
        ?Carbon $dueAt = null,
        ?WorkflowTemplate $template = null,
        ?string $resolution = null
    ): WorkflowInstance {
        return DB::transaction(function () use ($file, $steps, $starter, $type, $dueAt, $template, $resolution) {
            $instance = WorkflowInstance::create([
                'template_id' => $template?->id,
                'file_id' => $file->id,
                'folder_id' => $file->folder_id,
                'type' => $type,
                'status' => 'in_progress',
                'resolution_rule' => $template?->resolution_rule ?? 'serial',
                'started_by' => $starter?->id,
                'due_at' => $dueAt,
                'summary' => $resolution ? mb_substr(trim($resolution), 0, 1000) : null,
            ]);

            foreach (array_values($steps) as $index => $step) {
                $assigneeId = $step['assignee_id'] ?? null;
                $assigneeEmail = $step['assignee_email'] ?? null;

                if (! $assigneeId && $assigneeEmail) {
                    $assigneeId = User::where('email', $assigneeEmail)->value('id');
                }
                if ($assigneeId && ! $assigneeEmail) {
                    $assigneeEmail = User::where('id', $assigneeId)->value('email');
                }

                WorkflowTask::create([
                    'instance_id' => $instance->id,
                    'step_order' => $index + 1,
                    'step_name' => $step['step_name'] ?? ('Step ' . ($index + 1)),
                    'assignee_id' => $assigneeId,
                    'assignee_email' => $assigneeEmail,
                    'action_type' => $step['action_type'] ?? $type,
                    'status' => $index === 0 ? 'pending' : 'waiting',
                    'due_at' => isset($step['due_at']) ? Carbon::parse($step['due_at']) : $dueAt,
                ]);
            }

            if ($file->isFillable('approval_status')) {
                $file->forceFill(['approval_status' => 'Waiting Approval'])->save();
            }

            $this->audit->log("Started {$type} workflow for {$file->name}", [
                'event_type' => 'workflow.started',
                'subject' => $file,
                'file_id' => $file->id,
                'metadata' => ['instance_id' => $instance->id, 'steps' => count($steps)],
            ]);

            return $instance->load('tasks');
        });
    }

    public function decideTask(WorkflowTask $task, ?User $actor, string $decision, ?string $comment = null): WorkflowTask
    {
        $normalized = strtolower($decision);
        if (! in_array($normalized, ['approved', 'rejected', 'acknowledged'], true)) {
            throw new \InvalidArgumentException("Unsupported workflow decision: {$decision}");
        }

        return DB::transaction(function () use ($task, $actor, $normalized, $comment) {
            $task = WorkflowTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! in_array($task->status, ['pending'], true)) {
                throw new \RuntimeException('This workflow task is no longer pending.');
            }

            $task->forceFill([
                'status' => $normalized,
                'decision' => $normalized,
                'comment' => $comment,
                'decided_at' => now(),
                'assignee_id' => $task->assignee_id ?: $actor?->id,
                'assignee_email' => $task->assignee_email ?: $actor?->email,
            ])->save();

            $instance = $task->instance()->with('tasks', 'file')->firstOrFail();
            $file = $instance->file;
            $actorLabel = $actor?->email ?? $task->assignee_email ?? 'unknown';

            $this->audit->log("Workflow task '{$task->step_name}' {$normalized} by {$actorLabel}", [
                'event_type' => 'workflow.task_decided',
                'subject' => $file,
                'file_id' => $instance->file_id,
                'metadata' => [
                    'instance_id' => $instance->id,
                    'task_id' => $task->id,
                    'decision' => $normalized,
                    'comment' => $comment,
                    'actor' => $actorLabel,
                ],
            ]);

            if ($normalized === 'rejected') {
                $instance->tasks()
                    ->where('status', 'waiting')
                    ->update(['status' => 'skipped']);

                $instance->forceFill([
                    'status' => 'rejected',
                    'completed_at' => now(),
                    'summary' => "Rejected at step {$task->step_order} ({$task->step_name}) by {$actorLabel}.",
                ])->save();

                if ($file) {
                    $file->forceFill(['approval_status' => 'Rejected'])->save();
                }

                $this->audit->log("Workflow rejected for " . ($file->name ?? $instance->file_id), [
                    'event_type' => 'workflow.completed',
                    'subject' => $file,
                    'file_id' => $instance->file_id,
                    'metadata' => ['instance_id' => $instance->id, 'status' => 'rejected'],
                ]);
            } else {
                $nextTask = $instance->tasks()
                    ->where('status', 'waiting')
                    ->orderBy('step_order')
                    ->first();

                if ($nextTask) {
                    $nextTask->forceFill(['status' => 'pending'])->save();
                } else {
                    $finalStatus = $normalized === 'acknowledged' ? 'acknowledged' : 'approved';
                    $instance->forceFill([
                        'status' => $finalStatus,
                        'completed_at' => now(),
                        'summary' => "Completed ({$finalStatus}) with " . $instance->tasks->count() . ' step(s).',
                    ])->save();

                    if ($file) {
                        $file->forceFill([
                            'approval_status' => ucfirst($finalStatus),
                            'verified_by' => $actor?->id,
                            'verified_at' => now(),
                        ])->save();
                    }

                    $this->audit->log("Workflow {$finalStatus} for " . ($file->name ?? $instance->file_id), [
                        'event_type' => 'workflow.completed',
                        'subject' => $file,
                        'file_id' => $instance->file_id,
                        'metadata' => ['instance_id' => $instance->id, 'status' => $finalStatus],
                    ]);
                }
            }

            return $task->fresh();
        });
    }

    public function triggerForFolder(File $file, ?User $actor = null): ?WorkflowInstance
    {
        if (! $file->folder_id) {
            return null;
        }

        $template = WorkflowTemplate::where('folder_id', $file->folder_id)
            ->where('is_active', true)
            ->first();

        if (! $template || empty($template->steps)) {
            return null;
        }

        return $this->startWorkflow($file, $template->steps, $actor, $template->type, null, $template);
    }
}
