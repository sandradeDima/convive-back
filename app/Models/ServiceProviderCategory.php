<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ServiceProviderCategory extends Model
{
    protected $fillable = ['name', 'icon'];

    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(
            ServiceProvider::class,
            'service_provider_category',
            'service_provider_category_id',
            'service_provider_id',
        );
    }
}
