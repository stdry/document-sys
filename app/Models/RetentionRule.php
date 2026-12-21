<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RetentionRule extends Model
{
    use HasUuids;

    protected $fillable = [
        'folder_id',
        'name',
        'action',
        'after_days',
        'is_active',
        'last_run_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'after_days' => 'integer',
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id', 'id');
    }

    public function logs()
    {
        return $this->hasMany(RetentionLog::class, 'retention_rule_id', 'id')->orderByDesc('executed_at');
    }
}
