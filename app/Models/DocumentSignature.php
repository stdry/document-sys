<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DocumentSignature extends Model
{
    use HasUuids;

    protected $fillable = [
        'file_id',
        'attachment_id',
        'signer_id',
        'signer_email',
        'provider',
        'signature_hash',
        'signed_at',
    ];

    protected function casts(): array
    {
        return ['signed_at' => 'datetime'];
    }
}
