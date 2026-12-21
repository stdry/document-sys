<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FolderShare extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'token',
        'folder_id',
        'created_by',
        'by_link',
        'email',
        'user_group_id',
        'role',
        'expires_at',
        'revoked_at',
        'access_count',
        'last_accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'by_link' => 'boolean',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_accessed_at' => 'datetime',
            'access_count' => 'integer',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function userGroup()
    {
        return $this->belongsTo(UserGroup::class, 'user_group_id', 'id');
    }
}
