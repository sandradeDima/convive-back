<?php

namespace App\Enums;

enum UnitType: string
{
    case APARTMENT = 'apartment';
    case HOUSE = 'house';

    public function label(): string
    {
        return match($this) {
            self::APARTMENT => 'Departamento',
            self::HOUSE => 'Casa',
        };
    }
}
