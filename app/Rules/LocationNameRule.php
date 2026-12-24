<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class LocationNameRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/\A[А-Яа-яЁё](?:[А-Яа-яЁё\s-]*[А-Яа-яЁё])?\z/u', $value)) {
            $fail(__('The :attribute may contain Russian letters, spaces, and hyphens only and must start and end with a letter.'));
        }
    }
}
