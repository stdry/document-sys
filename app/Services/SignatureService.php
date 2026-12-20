<?php

namespace App\Services;

use App\Models\DocumentSignature;
use App\Models\File;
use App\Models\User;

class SignatureService
{
    public function __construct(private AuditService $audit)
    {
    }

    public function signInternal(File $file, User $signer, ?string $attachmentId = null): DocumentSignature
    {
        $attachmentId ??= $file->current_attachment_id ?? $file->attachment?->id;
        $signedAt = now();
        $hash = hash('sha256', implode('|', [
            (string) $file->id,
            (string) $attachmentId,
            (string) $signer->id,
            (string) $signer->email,
            $signedAt->toIso8601String(),
        ]));

        $signature = DocumentSignature::create([
            'file_id' => $file->id,
            'attachment_id' => $attachmentId,
            'signer_id' => $signer->id,
            'signer_email' => $signer->email,
            'provider' => 'internal',
            'signature_hash' => $hash,
            'signed_at' => $signedAt,
        ]);

        $this->audit->log("Signed file {$file->name} internally by {$signer->email}", [
            'event_type' => 'file.signed',
            'subject' => $file,
            'file_id' => $file->id,
            'metadata' => ['signature_id' => $signature->id, 'provider' => 'internal'],
        ]);

        return $signature;
    }
}
