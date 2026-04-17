<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable, \Laravel\Passport\HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'fcm_token',
        'must_change_password',
        'is_platform_admin',
        'is_manager',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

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
            'must_change_password' => 'boolean',
            'is_platform_admin' => 'boolean',
            'is_manager' => 'boolean',
        ];
    }

    /**
     * Get the profiles for the user.
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Get all condominiums the user belongs to through profiles.
     */
    public function condominiums()
    {
        return $this->hasManyThrough(
            Condominium::class,
            Profile::class,
            'user_id',
            'id',
            'id',
            'condominium_id'
        );
    }

    /**
     * Get the invitations sent by this user.
     */
    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invited_by');
    }

    /**
     * Check if the user has access to a specific condominium.
     */
    public function hasAccessTo(Condominium $condominium): bool
    {
        return $this->profiles()
            ->where('condominium_id', $condominium->id)
            ->exists();
    }

    /**
     * Get the user's profile for a specific condominium.
     */
    public function profileFor(Condominium $condominium): ?Profile
    {
        return $this->profiles()
            ->where('condominium_id', $condominium->id)
            ->first();
    }

    /**
     * Check if the user is an admin in a specific condominium.
     */
    public function isAdminIn(Condominium $condominium): bool
    {
        $profile = $this->profileFor($condominium);
        return $profile && $profile->isAdmin();
    }

    /**
     * Check if the user is a platform administrator.
     */
    public function isPlatformAdmin(): bool
    {
        return $this->is_platform_admin;
    }

    public function scopeIsManagerOrPlatformAdmin($query)
    {
        return $query->where('is_manager', true)->orWhere('is_platform_admin', true);
    }

    public function hasAccessToManager(array $condominiumIds): bool
    {
        return $this->profiles()
            ->whereIn('condominium_id', $condominiumIds)
            ->exists();
    }
}
