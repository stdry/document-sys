<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FolderMetadata extends Model
{
    use HasUuids;

    protected $table = 'folder_metadata';

    protected $fillable = [
        'folder_id',
        'metadata_id',
        'is_required',
        'inherit_to_children',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'inherit_to_children' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }

    public function metadata()
    {
        return $this->belongsTo(Metadata::class, 'metadata_id');
    }
}
