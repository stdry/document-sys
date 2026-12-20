<?php

namespace App\Services;

use App\Models\GlobalSetting;
use Illuminate\Validation\Rules\Password;

class PasswordPolicyService
{
    public function rule(): Password
    {
        $settings = GlobalSetting::pluck('value', 'name');
        $enabled = in_array((string) ($settings['enable_password_policy'] ?? '0'), ['1', 'true', 'on'], true);

        if (! $enabled) {
            return Password::min(8);
        }

        $minLength = max(6, (int) ($settings['minimum_length'] ?? 8));
        $rule = Password::min($minLength);

        $needsLower = in_array((string) ($settings['lowercase'] ?? '0'), ['1', 'true', 'on'], true);
        $needsUpper = in_array((string) ($settings['uppercase'] ?? '0'), ['1', 'true', 'on'], true);
        $needsNumbers = in_array((string) ($settings['numbers'] ?? '0'), ['1', 'true', 'on'], true);
        $needsSymbols = in_array((string) ($settings['special_characters'] ?? '0'), ['1', 'true', 'on'], true);

        if ($needsLower || $needsUpper) {
            $rule = $rule->mixedCase();
        }
        if ($needsNumbers) {
            $rule = $rule->numbers();
        }
        if ($needsSymbols) {
            $rule = $rule->symbols();
        }

        return $rule;
    }
}
