<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RetentionLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'retention_rule_id',
        'resource_type',
        'resource_id',
        'action',
        'notes',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'executed_at' => 'datetime',
        ];
    }
}
