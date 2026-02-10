<?php

namespace App\Enums;

enum PlanType: string
{
    case FREE = 'free';
    case PRO = 'pro';

    public function label(): string
    {
        return match($this) {
            self::FREE => 'Plan Gratuito',
            self::PRO => 'Plan Profesional',
        };
    }
}
