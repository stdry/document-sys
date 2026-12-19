<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    use HasUuids;

    public $fillable = [
        'file_id',
        'name',
        'file',
        'file_type',
        'file_size',
        'version_number',
        'checksum',
        'notes',
        'is_current',
        'path',
        'custom_fields',
        'created_by',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'version_number' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    public function has_file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
