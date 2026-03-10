<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'condominium_id',
        'user_id',
        'title',
        'description',
        'status',
        'end_date',
        'is_anonymous',
        'allow_multiple_selection',
    ];

    protected $casts = [
        'end_date'                 => 'datetime',
        'is_anonymous'             => 'boolean',
        'allow_multiple_selection' => 'boolean',
    ];

    // ── Relationships ──────────────────────────────────

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function options()
    {
        return $this->hasMany(PollOption::class);
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }

    // ── Scopes ─────────────────────────────────────────

    public function scopeForCondominium($query, int $condominiumId)
    {
        return $query->where('condominium_id', $condominiumId);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'activa');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'cerrada');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'programada');
    }

    // ── Accessors ──────────────────────────────────────

    public function getTotalVotesAttribute(): int
    {
        return $this->votes()->count();
    }
}
