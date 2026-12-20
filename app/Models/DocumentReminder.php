<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DocumentReminder extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'file_id',
        'folder_id',
        'title',
        'remind_at',
        'recurrence',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'remind_at' => 'datetime',
        ];
    }
}
