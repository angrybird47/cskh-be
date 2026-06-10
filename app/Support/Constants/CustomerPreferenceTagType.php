<?php

namespace App\Support\Constants;

class CustomerPreferenceTagType
{
    public const PREFERRED_VIBE = 'preferred_vibe';
    public const FAVORITE_FOOD = 'favorite_food';
    public const MUST_HAVE = 'must_have';
    public const PAIN_POINT = 'pain_point';
    public const BOOKING_FOR = 'booking_for';

    public static function values(): array
    {
        return [
            self::PREFERRED_VIBE,
            self::FAVORITE_FOOD,
            self::MUST_HAVE,
            self::PAIN_POINT,
            self::BOOKING_FOR,
        ];
    }
}
