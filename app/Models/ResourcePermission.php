<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ResourcePermission extends Model
{
    use HasUuids;

    public const PERMISSIONS = [
        'view',
        'download',
        'upload',
        'edit',
        'delete',
        'manage_permission',
        'manage_workflow',
    ];

    protected $fillable = [
        'resource_type',
        'resource_id',
        'grantee_type',
        'grantee_id',
        'permission',
        'is_allowed',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
        ];
    }

    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by', 'id');
    }
}
