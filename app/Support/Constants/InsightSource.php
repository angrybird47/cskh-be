<?php

namespace App\Support\Constants;

class InsightSource
{
    public const BOOKING = 'booking';
    public const EXPERIENCE_FEEDBACK = 'experience_feedback';
    public const PERIODIC_CHECKIN = 'periodic_checkin';
    public const LIFE_OBSERVATION = 'life_observation';

    public static function values(): array
    {
        return [
            self::BOOKING,
            self::EXPERIENCE_FEEDBACK,
            self::PERIODIC_CHECKIN,
            self::LIFE_OBSERVATION,
        ];
    }

    public static function labels(): array
    {
        return [
            self::BOOKING => 'Khi khach dat cho',
            self::EXPERIENCE_FEEDBACK => 'Khi hoi trai nghiem',
            self::PERIODIC_CHECKIN => 'Khi hoi tham dinh ky',
            self::LIFE_OBSERVATION => 'Quan sat doi song',
        ];
    }

    public static function normalize(?string $source): ?string
    {
        if ($source === null || $source === '') {
            return $source;
        }

        $map = [
            'khi khach dat cho' => self::BOOKING,
            'khi khách đặt chỗ' => self::BOOKING,
            'khi hoi trai nghiem' => self::EXPERIENCE_FEEDBACK,
            'khi hỏi trải nghiệm' => self::EXPERIENCE_FEEDBACK,
            'khi hoi tham dinh ky' => self::PERIODIC_CHECKIN,
            'khi hỏi thăm định kì' => self::PERIODIC_CHECKIN,
            'khi hỏi thăm định kỳ' => self::PERIODIC_CHECKIN,
            'quan sat doi song' => self::LIFE_OBSERVATION,
            'quan sát đời sống' => self::LIFE_OBSERVATION,
        ];

        $key = function_exists('mb_strtolower')
            ? mb_strtolower(trim($source))
            : strtolower(trim($source));

        return $map[$key] ?? $source;
    }
}
