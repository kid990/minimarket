<?php

namespace App\Models;

use App\Concerns\MapsEnglishAttributes;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int|null $tienda_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $rol
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'rol', 'tienda_id', 'email_verified_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MapsEnglishAttributes, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected function englishAliases(): array
    {
        return [
            'role' => 'rol',
            'tenant_id' => 'tienda_id',
        ];
    }

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CASHIER = 'cajero';

    /**
     * Determine whether the user is an administrator of the store.
     */
    public function isAdmin(): bool
    {
        return $this->rol === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user is a cashier of the store.
     */
    public function isCashier(): bool
    {
        return $this->rol === self::ROLE_CASHIER;
    }

    /**
     * Determine whether the user manages the whole platform.
     */
    public function isSuperAdmin(): bool
    {
        return $this->rol === self::ROLE_SUPERADMIN;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the store that owns the user.
     */
    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    /**
     * English API alias.
     */
    public function tenant(): BelongsTo
    {
        return $this->tienda();
    }
}
