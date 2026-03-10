<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorInvitationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'visitor_invitation_id',
        'entry_time',
        'exit_time',
        'guard_name',
        'entrant_name',
        'entrant_document',
        'vehicle_plate',
    ];

    protected function casts(): array
    {
        return [
            'entry_time' => 'datetime',
            'exit_time' => 'datetime',
        ];
    }

    public function visitorInvitation(): BelongsTo
    {
        return $this->belongsTo(VisitorInvitation::class);
    }
}
