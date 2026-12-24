<?php

namespace App\Models;

use App\Models\Concerns\HasFormattedLocationName;
use App\Models\Contracts\SoftDeletable;
use App\Policies\CountryPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Jenishev\Laravel\Support\Eloquent\Casts\AsTrimmedString;

/**
 * @property string $name
 */
#[Fillable(['code', 'name'])]
#[UsePolicy(CountryPolicy::class)]
class Country extends Model implements SoftDeletable
{
    use HasFormattedLocationName;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('country-codes');
        });

        static::deleted(function () {
            Cache::forget('country-codes');
        });
    }

    protected function casts()
    {
        return [
            'code' => AsTrimmedString::class,
            // 'name' refer to name attribute
        ];
    }

    /** @return array<string, string> */
    public static function codes(): array
    {
        return Cache::rememberForever(
            'country-codes',
            fn () => Country::pluck('name', 'code')->all()
        );
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }
}
