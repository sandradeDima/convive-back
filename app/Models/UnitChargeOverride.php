<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitChargeOverride extends Model
{
    protected $fillable = [
        'charge_id',
        'unit_id',
        'amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function charge()
    {
        return $this->belongsTo(Charge::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
