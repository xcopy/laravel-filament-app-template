<?php

namespace App\Models\Concerns;

use App\Models\Country;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Country $country
 */
trait BelongsToCountry
{
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
