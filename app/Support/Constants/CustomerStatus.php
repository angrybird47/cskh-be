<?php

namespace App\Support\Constants;

class CustomerStatus
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const BLOCKED = 'blocked';

    public static function values(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
            self::BLOCKED,
        ];
    }
}
