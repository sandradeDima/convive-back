<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    protected $fillable = [
        'condominium_id',
        'name',
        'amount',
        'type',
        'frequency',
        'day_of_month',
        'charge_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
            'day_of_month' => 'integer',
            'charge_date' => 'date',
        ];
    }

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function overrides()
    {
        return $this->hasMany(UnitChargeOverride::class);
    }
}
