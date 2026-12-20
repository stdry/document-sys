<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EForm extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'description', 'folder_id', 'schema', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['schema' => 'array', 'is_active' => 'boolean'];
    }

    public function submissions()
    {
        return $this->hasMany(EFormSubmission::class, 'e_form_id', 'id');
    }
}
