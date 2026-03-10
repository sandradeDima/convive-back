<?php

namespace App\Models;

use App\Enums\PlanType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Condominium extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'condominiums';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'address',
        'email',
        'phone',
        'logo_path',
        'payment_qr_path',
        'plan_type',
        'is_active',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['logo_url', 'payment_qr_url'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_type' => PlanType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the units for the condominium.
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * Get the profiles for the condominium.
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Get the invitations for the condominium.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Get all users associated with this condominium through profiles.
     */
    public function users()
    {
        return $this->hasManyThrough(User::class, Profile::class, 'condominium_id', 'id', 'id', 'user_id');
    }

    /**
     * Scope a query to only include active condominiums.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the URL for the condominium logo.
     *
     * @return string|null
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? \Illuminate\Support\Facades\Storage::url($this->logo_path) : null;
    }

    /**
     * Get the URL for the payment QR image.
     *
     * @return string|null
     */
    public function getPaymentQrUrlAttribute(): ?string
    {
        return $this->payment_qr_path ? \Illuminate\Support\Facades\Storage::url($this->payment_qr_path) : null;
    }

    /**
     * Scope a query to only include pro plan condominiums.
     */
    public function scopePro($query)
    {
        return $query->where('plan_type', PlanType::PRO);
    }

    /**
     * Scope a query to only include free plan condominiums.
     */
    public function scopeFree($query)
    {
        return $query->where('plan_type', PlanType::FREE);
    }
}
