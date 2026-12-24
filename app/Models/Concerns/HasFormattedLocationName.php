<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait HasFormattedLocationName
{
    /** @return Attribute<string, string> */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (blank($value)) {
                    return null;
                }

                $value = Str::squish($value);

                $value = preg_replace('/\s*-\s*/u', '-', $value);

                $value = Str::lower($value);

                $lowercaseWords = [
                    'на',
                    'в',
                    'во',
                    'у',
                    'и',
                    'о',
                    'об',
                    'от',
                    'по',
                    'с',
                    'со',
                    'из',
                    'под',
                    'над',
                    'за',
                    'при',
                ];

                $tokens = preg_split('/([\s\-]+)/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE);

                $result = '';

                foreach ($tokens as $index => $token) {
                    if (preg_match('/^[\s\-]+$/u', $token)) {
                        $result .= $token;

                        continue;
                    }

                    if ($index === 0 || ! in_array($token, $lowercaseWords, true)) {
                        $result .= Str::ucfirst($token);
                    } else {
                        $result .= $token;
                    }
                }

                return $result;
            }
        );
    }
}
