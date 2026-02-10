<?php

namespace App\Enums;

enum PetType: string
{
    case DOG = 'dog';
    case CAT = 'cat';
    case OTHER = 'other';

    public function label(): string
    {
        return match($this) {
            self::DOG => 'Perro',
            self::CAT => 'Gato',
            self::OTHER => 'Otro',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::DOG => '🐕',
            self::CAT => '🐈',
            self::OTHER => '🐾',
        };
    }
}
