<?php

namespace App\Enums;

enum Role: string
{
    case AdvancedAdmin = 'advanced_admin';
    case StandardAdmin = 'standard_admin';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return __(str($this->value)
            ->lower()
            ->headline()
            ->prepend('Role:')
            ->value());
    }
}
