<?php

namespace App\Support;

use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SimilarLocations
{
    /** @return Collection<int, string> */
    public static function for(array $data, ?int $ignoreId = null): Collection
    {
        return SimilarNames::find(
            (string) ($data['name'] ?? ''),
            Location::query()
                ->where('country_id', $data['country_id'] ?? null)
                ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId)),
        );
    }
}
