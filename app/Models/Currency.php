<?php

namespace App\Models;

use App\Models\Contracts\SoftDeletable;
use App\Policies\CurrencyPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Jenishev\Laravel\Support\Eloquent\Casts\AsTrimmedString;

#[Fillable(['code', 'name'])]
#[UsePolicy(CurrencyPolicy::class)]
class Currency extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected function casts()
    {
        return [
            'code' => AsTrimmedString::class,
            'name' => AsTrimmedString::class,
        ];
    }

    #[Scope]
    protected function usdAndCny(Builder $query): void
    {
        /** @var Builder<Currency> $query */
        $query->whereIn('code', ['USD', 'CNY']);
    }
}
