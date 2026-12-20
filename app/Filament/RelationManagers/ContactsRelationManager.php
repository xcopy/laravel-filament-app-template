<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Contacts\ContactResource;

class ContactsRelationManager extends RelationManager
{
    protected static string $relationship = 'contacts';

    protected static ?string $relatedResource = ContactResource::class;
}
