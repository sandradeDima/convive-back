<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderPackage extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'condominium_id',
        'user_id',
        'unit_id',
        'resident_name',
        'unit_number',
        'description',
        'carrier',
        'status',
        'notes',
        'received_at',
        'delivered_at',
        'received_by',
        'delivered_by',
    ];

    protected $casts = [
        'received_at'  => 'datetime',
        'delivered_at' => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function deliveredByUser()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    // ── Scopes ─────────────────────────────────────────

    public function scopeForCondominium($query, int $condominiumId)
    {
        return $query->where('condominium_id', $condominiumId);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', 'entregado');
    }
}
