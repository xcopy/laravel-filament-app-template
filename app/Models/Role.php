<?php

namespace App\Models;

use App\Enums\Role as RoleEnum;
use App\Policies\RolePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\Permission\Models\Role as BaseRole;

/**
 * @property-read RoleEnum $role_name
 * @property-read string $translated_name
 */
#[UsePolicy(RolePolicy::class)]
class Role extends BaseRole
{
    protected $attributes = [
        'guard_name' => 'web',
    ];

    protected function roleName(): Attribute
    {
        return Attribute::make(
            get: fn () => RoleEnum::tryFrom($this->name),
        );
    }

    protected function translatedName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role_name instanceof RoleEnum
                ? $this->role_name->label()
                : $this->name
        );
    }
}
