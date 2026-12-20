<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'url', 'secret', 'events', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['events' => 'array', 'is_active' => 'boolean'];
    }
}
