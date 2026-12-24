<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SimilarNames
{
    /** @return Collection<int, string> */
    public static function find(string $input, Builder $candidates, int $limit = 5): Collection
    {
        $needle = self::key($input);
        $maxDistance = max(1, intdiv(strlen($needle), 5));

        return $candidates->pluck('name')
            ->map(fn (string $name) => [$name, levenshtein($needle, self::key($name))])
            ->filter(fn (array $row) => $row[1] <= $maxDistance)
            ->sortBy(1)
            ->take($limit)
            ->map(fn (array $row) => $row[0])
            ->values();
    }

    private static function key(string $value): string
    {
        return str($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '')->value();
    }
}
