<?php

namespace App\Filament\Commands\FileGenerators\Resources;

use App\Filament\RelationManagers\RelationManager;
use Filament\Commands\FileGenerators\Resources\RelationManagerClassGenerator as BaseRelationManagerClassGenerator;

class RelationManagerClassGenerator extends BaseRelationManagerClassGenerator
{
    public function getExtends(): string
    {
        return RelationManager::class;
    }
}
