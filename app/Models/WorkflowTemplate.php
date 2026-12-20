<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkflowTemplate extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'type',
        'folder_id',
        'resolution_rule',
        'steps',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id', 'id');
    }
}
