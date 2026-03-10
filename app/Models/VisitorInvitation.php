<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class VisitorInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'user_id',
        'condominium_id',
        'visitor_name',
        'document_number',
        'type',
        'status',
        'start_date',
        'expiry_date',
        'qr_code',
        'limit_count',
        'use_count',
        'allowed_days',
        'vehicle_plate',
        'vehicle_model',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expiry_date' => 'date',
            'allowed_days' => 'array',
            'limit_count' => 'integer',
            'use_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VisitorInvitation $inv) {
            if (empty($inv->qr_code)) {
                $inv->qr_code = 'VIS-' . strtoupper(Str::random(8));
            }
        });
    }

    // ── Relationships ────────────────────────────────────

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function condominium(): BelongsTo
    {
        return $this->belongsTo(Condominium::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VisitorInvitationLog::class);
    }

    // ── Computed Status ──────────────────────────────────

    /**
     * Auto-expire invitations past their expiry date.
     */
    public function getComputedStatusAttribute(): string
    {
        if ($this->status === 'revoked') {
            return 'revoked';
        }

        if ($this->expiry_date && $this->expiry_date->isPast()) {
            return 'expired';
        }

        if ($this->type === 'specific' && $this->use_count > 0 && $this->status !== 'revoked') {
            // For single-use specific invitations
        }

        if ($this->limit_count && $this->use_count >= $this->limit_count) {
            return 'used';
        }

        return $this->status;
    }

    // ── Scopes ───────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', now()->toDateString());
            });
    }
}
