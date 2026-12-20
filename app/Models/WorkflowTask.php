<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkflowTask extends Model
{
    use HasUuids;

    protected $fillable = [
        'instance_id',
        'step_order',
        'step_name',
        'assignee_id',
        'assignee_email',
        'action_type',
        'status',
        'decision',
        'comment',
        'due_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'due_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function instance()
    {
        return $this->belongsTo(WorkflowInstance::class, 'instance_id', 'id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id', 'id');
    }
}
