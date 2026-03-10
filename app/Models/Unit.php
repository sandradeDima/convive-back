<?php

namespace App\Models;

use App\Enums\UnitStatus;
use App\Enums\UnitType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'condominium_id',
        'name',
        'floor',
        'type',
        'status',
        'intercom',
        'storage_unit',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => UnitType::class,
            'status' => UnitStatus::class,
        ];
    }

    /**
     * Get the condominium that owns the unit.
     */
    public function condominium(): BelongsTo
    {
        return $this->belongsTo(Condominium::class);
    }

    /**
     * Get the profiles associated with this unit.
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Get the expenses associated with this unit.
     */
    public function unitExpenses(): HasMany
    {
        return $this->hasMany(UnitExpense::class);
    }

    /**
     * Get the invitations associated with this unit.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Get the residents (users) of this unit.
     */
    public function residents()
    {
        return $this->hasManyThrough(
            User::class,
            Profile::class,
            'unit_id',
            'id',
            'id',
            'user_id'
        )->where('profiles.role', 'resident');
    }

    /**
     * Get the pets associated with this unit.
     */
    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class);
    }

    /**
     * Get the vehicles associated with this unit.
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * Scope a query to only include apartments.
     */
    public function scopeApartments($query)
    {
        return $query->where('type', UnitType::APARTMENT);
    }

    /**
     * Scope a query to only include houses.
     */
    public function scopeHouses($query)
    {
        return $query->where('type', UnitType::HOUSE);
    }
}
