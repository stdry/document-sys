<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Metadata extends Model
{
    protected $table = 'metadatas';

    public const FIELD_TYPES = ['text', 'number', 'date', 'dropdown', 'boolean'];

    public $fillable = [
        'folder_id',
        'file_id',
        'name',
        'description',
        'allow_multiple_use',
        'data_type',
        'field_type',
        'options',
        'is_required',
        'scope_type',
        'scope_value',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'allow_multiple_use' => 'boolean',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id', 'id');
    }

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function getOptionListAttribute(): array
    {
        if (! $this->options) {
            return [];
        }

        $decoded = json_decode((string) $this->options, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('strval', $decoded)));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $this->options))));
    }
}
