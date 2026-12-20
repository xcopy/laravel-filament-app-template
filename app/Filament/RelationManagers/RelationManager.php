<?php

namespace App\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager as BaseRelationManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Number;

class RelationManager extends BaseRelationManager
{
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Builder $relationship */
        $relationship = $ownerRecord->{static::getRelationshipName()}();

        return (string) Number::abbreviate($relationship->count());
    }
}
