<?php

namespace App\Filament\Schemas\Components;

use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;

class LinkEntry extends TextEntry
{
    /** @var class-string<Resource>|null */
    protected static ?string $resource = null;

    protected static ?string $relationAlias = null;

    public function resource(string $resource): static
    {
        static::$resource = $resource;

        return $this;
    }

    public function relationAlias(string $relationAlias): static
    {
        static::$relationAlias = $relationAlias;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $checkAccess = function (?string &$relation = null) {
            $relation = str(static::getDefaultName() ?? $this->getName())
                ->explode('.')
                ->first();

            return user()->can(sprintf('view:%s', static::$relationAlias ?? $relation));
        };

        $this
            ->url(function (Model $record) use ($checkAccess) {
                if (! $checkAccess($relation)) {
                    return null;
                }

                $resource = static::$resource;
                $related = $record->getRelationValue($relation);

                return ($resource && $related)
                    ? $resource::getUrl('view', ['record' => $related])
                    : null;
            })
            ->icon(fn () => $checkAccess() ? 'fas-link' : null)
            ->iconPosition(IconPosition::After);
    }
}
