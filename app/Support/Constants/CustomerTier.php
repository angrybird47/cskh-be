<?php

namespace App\Support\Constants;

class CustomerTier
{
    public const SILVER = 'silver';
    public const GOLD = 'gold';
    public const PLATINUM = 'platinum';
    public const DIAMOND = 'diamond';

    public static function values(): array
    {
        return [
            self::SILVER,
            self::GOLD,
            self::PLATINUM,
            self::DIAMOND,
        ];
    }
}
