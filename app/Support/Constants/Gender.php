<?php

namespace App\Support\Constants;

class Gender
{
    public const MALE = 'male';
    public const FEMALE = 'female';
    public const OTHER = 'other';

    public static function values(): array
    {
        return [
            self::MALE,
            self::FEMALE,
            self::OTHER,
        ];
    }
}
