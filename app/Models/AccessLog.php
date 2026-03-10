<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'condominium_id',
        'unit_id',
        'unit_name',
        'visitor_name',
        'visitor_dni',
        'type',
        'plate',
        'notes',
        'status',
        'entry_at',
        'exit_at',
        'registered_by',
        'exit_registered_by',
    ];

    protected $casts = [
        'entry_at' => 'datetime',
        'exit_at'  => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function registeredByUser()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function exitRegisteredByUser()
    {
        return $this->belongsTo(User::class, 'exit_registered_by');
    }

    // ── Scopes ─────────────────────────────────────────

    public function scopeForCondominium($query, int $condominiumId)
    {
        return $query->where('condominium_id', $condominiumId);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'activo');
    }

    public function scopeExited($query)
    {
        return $query->where('status', 'salida');
    }
}
