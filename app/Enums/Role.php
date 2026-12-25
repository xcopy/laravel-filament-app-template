<?php

namespace App\Enums;

use Jenishev\Laravel\Support\Enums\Concerns\HasChoices;
use Jenishev\Laravel\Support\Enums\Concerns\HasLabels;
use Jenishev\Laravel\Support\Enums\Concerns\HasValues;

enum Role: string
{
    use HasChoices;
    use HasLabels;
    use HasValues;

    case AdvancedAdmin = 'advanced_admin';
    case StandardAdmin = 'standard_admin';
    case SuperAdmin = 'super_admin';
}
