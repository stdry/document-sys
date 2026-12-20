<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EFormSubmission extends Model
{
    use HasUuids;

    protected $fillable = ['e_form_id', 'file_id', 'data', 'status', 'submitted_by'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function form()
    {
        return $this->belongsTo(EForm::class, 'e_form_id', 'id');
    }
}
