<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FolderViewPreference extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'folder_id',
        'view_mode',
        'columns',
        'sort',
        'per_page',
    ];

    protected function casts(): array
    {
        return [
            'columns' => 'array',
            'sort' => 'array',
            'per_page' => 'integer',
        ];
    }
}
