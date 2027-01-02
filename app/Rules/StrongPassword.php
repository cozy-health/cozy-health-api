<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    // App accounts also need both letter cases and a special character.
    public function __construct(private readonly bool $mixed = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $common = require __DIR__.'/../../resources/security/common_passwords.php';
        $weak = ! is_string($value) || strlen($value) < 8 || strlen($value) > 255 ||
            ! preg_match('/[a-z]/i', $value) || ! preg_match('/[0-9]/', $value) || in_array(strtolower($value), $common, true);
        if (! $weak && $this->mixed) {
            $weak = ! preg_match('/[A-Z]/', $value) || ! preg_match('/[a-z]/', $value) || ! preg_match('/[^A-Za-z0-9]/', $value);
        }
        if ($weak) {
            $fail($this->mixed
                ? 'Use 8–255 characters with a capital letter, a small letter, a number and a special character, and avoid common passwords.'
                : 'Use 8–255 characters including a letter and number, and avoid common passwords.');
        }
    }
}
