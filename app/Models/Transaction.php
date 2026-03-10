<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'condominium_id',
        'type',
        'category',
        'description',
        'amount',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function scopeIncome($query)
    {
        return $query->where('type', 'ingreso');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'egreso');
    }
}
