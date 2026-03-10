<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommonArea extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'condominium_id',
        'name',
        'description',
        'status',
        'pricing_type',
        'price',
        'open_time',
        'close_time',
        'capacity',
        'conditions',
        'image_path',
    ];


    protected $casts = [
        'price' => 'float',
        'capacity' => 'integer',
    ];

    public function condominium()
    {
        return $this->belongsTo(Condominium::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
