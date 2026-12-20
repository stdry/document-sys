<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DocumentNumberingRule extends Model
{
    use HasUuids;

    protected $fillable = [
        'folder_id',
        'file_type',
        'prefix',
        'date_format',
        'separator',
        'padding',
        'next_counter',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'padding' => 'integer',
            'next_counter' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
