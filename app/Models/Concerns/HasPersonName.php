<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Stringable;

/**
 * @property-read string $display_label
 * @property-read string $full_name
 */
trait HasPersonName
{
    /** @return Attribute<string, never> */
    protected function displayLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => str($this->getAttribute('last_name'))
                ->append(' ', str($this->getAttribute('first_name'))->take(1), '.')
                ->when(
                    $this->hasAttribute('patronymic') && $this->getAttribute('patronymic'),
                    fn (Stringable $str) => $str->append(' ', str($this->getAttribute('patronymic'))->take(1), '.')
                )
                ->trim()
                ->toString()
        );
    }

    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => str($this->getAttribute('last_name'))
                ->append(' ', $this->getAttribute('first_name'))
                ->when(
                    $this->hasAttribute('patronymic') && $this->getAttribute('patronymic'),
                    fn (Stringable $str) => $str->append(' ', $this->getAttribute('patronymic'))
                )
                ->trim()
                ->toString()
        );
    }
}
