<?php

namespace App\Services;

use App\Models\User;

class WatermarkService
{
    public function buildText(?User $user, string $label = 'CONFIDENTIAL'): string
    {
        $who = $user ? ($user->email ?: $user->name) : 'Public Share';
        return sprintf('%s • %s • %s', $label, $who, now()->format('Y-m-d H:i'));
    }

    public function headers(string $watermarkText): array
    {
        return [
            'X-Docsys-Watermark' => $watermarkText,
        ];
    }
}
