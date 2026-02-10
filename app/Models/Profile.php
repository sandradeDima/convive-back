<?php

namespace App\Models;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Profile extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'condominium_id',
        'unit_id',
        'role',
        'status',
        'occupant_type',
        'is_primary',
        'phone',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ProfileRole::class,
            'status' => ProfileStatus::class,
            'is_primary' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the condominium that owns the profile.
     */
    public function condominium(): BelongsTo
    {
        return $this->belongsTo(Condominium::class);
    }

    /**
     * Get the unit that owns the profile (for residents).
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Scope a query to only include active profiles.
     */
    public function scopeActive($query)
    {
        return $query->where('status', ProfileStatus::ACTIVE);
    }

    /**
     * Scope a query to only include inactive profiles.
     */
    public function scopeInactive($query)
    {
        return $query->where('status', ProfileStatus::INACTIVE);
    }

    /**
     * Scope a query to only include admin profiles.
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', ProfileRole::ADMIN);
    }

    /**
     * Scope a query to only include resident profiles.
     */
    public function scopeResidents($query)
    {
        return $query->where('role', ProfileRole::RESIDENT);
    }

    /**
     * Scope a query to only include guard profiles.
     */
    public function scopeGuards($query)
    {
        return $query->where('role', ProfileRole::GUARD);
    }

    /**
     * Check if the profile is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === ProfileRole::ADMIN;
    }

    /**
     * Check if the profile is a resident.
     */
    public function isResident(): bool
    {
        return $this->role === ProfileRole::RESIDENT;
    }

    /**
     * Check if the profile is a guard.
     */
    public function isGuard(): bool
    {
        return $this->role === ProfileRole::GUARD;
    }

    /**
     * Check if the profile is active.
     */
    public function isActive(): bool
    {
        return $this->status === ProfileStatus::ACTIVE;
    }
}
