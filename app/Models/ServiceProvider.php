<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceProvider extends Model
{
    protected $fillable = [
        'condominium_id',
        'name',
        'phone',
        'email',
        'description',
        'photo_url',
    ];

    // ── Relationships ──────────────────────────────────

    public function condominium(): BelongsTo
    {
        return $this->belongsTo(Condominium::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            ServiceProviderCategory::class,
            'service_provider_category',
            'service_provider_id',
            'service_provider_category_id',
        );
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ServiceProviderReview::class);
    }

    // ── Scopes ─────────────────────────────────────────

    public function scopeForCondominium($query, int $condominiumId)
    {
        return $query->where('condominium_id', $condominiumId);
    }

    // ── Accessors ──────────────────────────────────────

    public function getAverageRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }

    public function getReviewCountAttribute(): int
    {
        return $this->reviews()->count();
    }
}
