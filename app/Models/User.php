<?php

namespace App\Models;

use App\Enums\Role as RoleEnum;
use App\Models\Concerns\HasPersonName;
use App\Models\Concerns\InteractsWithMedia;
use App\Models\Concerns\LogsActivity;
use App\Models\Contracts\Blameable;
use App\Models\Contracts\HasActivityLog;
use App\Models\Contracts\HasMedia;
use App\Models\Contracts\SoftDeletable;
use App\Observers\UserObserver;
use App\Policies\UserPolicy;
use BezhanSalleh\FilamentShield\Support\Utils;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName as HasFilamentName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Jenishev\Laravel\Support\Eloquent\Casts\AsEmailString;
use Jenishev\Laravel\Support\Eloquent\Casts\AsTitledString;
use Mattiverse\Userstamps\Traits\Userstamps;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'first_name',
    'last_name',
    'email',
    'email_verified_at',
    'password',
    'is_active',
    'has_email_authentication',
])]
#[Hidden([
    'password',
    'remember_token',
])]
#[ObservedBy(UserObserver::class)]
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable implements Blameable, FilamentUser, HasActivityLog, HasEmailAuthentication, HasFilamentName, HasMedia, MustVerifyEmail, SoftDeletable
{
    use HasFactory;
    use HasPersonName;
    use HasRoles;
    use InteractsWithEmailAuthentication;
    use InteractsWithMedia;
    use LogsActivity;
    use Notifiable;
    use SoftDeletes;
    use Userstamps;

    protected $attributes = [
        'is_active' => true,
        'has_email_authentication' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_name' => AsTitledString::class,
            'last_name' => AsTitledString::class,
            'email' => AsEmailString::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'has_email_authentication' => 'boolean',
        ];
    }

    public static function getAttributeLabels(): array
    {
        return [
            'first_name' => __('First Name'),
            'last_name' => __('Last Name'),
            'email' => __('Email'),
            'email_verified_at' => __('Email Verified'),
            'password' => __('Password'),
            'is_active' => __('Active'),
        ];
    }

    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => sprintf('%s %s', $this->last_name, $this->first_name),
        );
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin';
    }

    public function getFilamentName(): string
    {
        return $this->display_label;
    }

    public function assignedCompanyIds(): array
    {
        return once(
            fn () => DB::table('company_user')
                ->where('user_id', $this->getKey())
                ->pluck('company_id')
                ->all()
        );
    }

    public function isAdvancedAdmin(): bool
    {
        return $this->hasRole(RoleEnum::AdvancedAdmin);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Utils::getSuperAdminName());
    }

    public function hasFullAccess(): bool
    {
        return $this->hasAnyRole(
            Utils::getSuperAdminName(),
            RoleEnum::AdvancedAdmin
        );
    }

    public function canImpersonate(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canBeImpersonated(): bool
    {
        return ! $this->isSuperAdmin();
    }
}
