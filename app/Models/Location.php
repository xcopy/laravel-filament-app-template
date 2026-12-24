<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCountry;
use App\Models\Concerns\HasFormattedLocationName;
use App\Models\Contracts\SoftDeletable;
use App\Policies\LocationPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 */
#[Fillable(['country_id', 'name'])]
#[UsePolicy(LocationPolicy::class)]
class Location extends Model implements SoftDeletable
{
    use BelongsToCountry;
    use HasFormattedLocationName;
    use SoftDeletes;

    protected function casts()
    {
        return [
            'country_id' => 'integer',
            // 'name' refer to name attribute
        ];
    }

    public function format(): string
    {
        return sprintf('%s (%s)', $this->name, $this->country->name);
    }
}
