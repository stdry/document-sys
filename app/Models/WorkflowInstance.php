<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkflowInstance extends Model
{
    use HasUuids;

    protected $fillable = [
        'template_id',
        'file_id',
        'folder_id',
        'type',
        'status',
        'resolution_rule',
        'started_by',
        'due_at',
        'completed_at',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function template()
    {
        return $this->belongsTo(WorkflowTemplate::class, 'template_id', 'id');
    }

    public function tasks()
    {
        return $this->hasMany(WorkflowTask::class, 'instance_id', 'id')->orderBy('step_order');
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by', 'id');
    }
}
