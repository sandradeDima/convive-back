<?php

namespace App\Enums;

enum ProfileRole: string
{
    case ADMIN = 'admin';
    case RESIDENT = 'resident';
    case GUARD = 'guard';

    public function label(): string
    {
        return match($this) {
            self::ADMIN => 'Administrador',
            self::RESIDENT => 'Residente',
            self::GUARD => 'Guardia',
        };
    }
}
