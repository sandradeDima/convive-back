<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = [
        'condominium_id',
        'created_by',
        'title',
        'body',
        'type',
        'target',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function units()
    {
        return $this->belongsToMany(Unit::class, 'notice_units');
    }

    public function scopeForCondominium($query, $condominiumId)
    {
        return $query->where('condominium_id', $condominiumId);
    }
}
