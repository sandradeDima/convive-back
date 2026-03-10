<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitExpense extends Model
{
    protected $fillable = [
        'condominium_id',
        'unit_id',
        'charge_id',
        'period',
        'concept',
        'amount',
        'due_date',
        'status',
        'paid_at',
        'payment_receipt_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function paymentReceipt()
    {
        return $this->belongsTo(PaymentReceipt::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'pagado');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'pendiente')->where('due_date', '<', now());
    }
}
