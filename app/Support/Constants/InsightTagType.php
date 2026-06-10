<?php

namespace App\Support\Constants;

class InsightTagType
{
    public const PERSONALITY = 'personality';
    public const INTEREST = 'interest';
    public const DELIGHTER = 'delighter';
    public const CONCERN = 'concern';
    public const REMEMBER = 'remember';

    public static function values(): array
    {
        return [
            self::PERSONALITY,
            self::INTEREST,
            self::DELIGHTER,
            self::CONCERN,
            self::REMEMBER,
        ];
    }

    public static function requestMap(): array
    {
        return [
            'personality' => self::PERSONALITY,
            'interests' => self::INTEREST,
            'delighters' => self::DELIGHTER,
            'concerns' => self::CONCERN,
            'remember' => self::REMEMBER,
        ];
    }
}
