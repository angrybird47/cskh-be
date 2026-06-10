<?php

namespace App\Helpers;

class PhoneHelper
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = trim($phone);

        return preg_replace('/[\s\-.()]/', '', $phone);
    }
}
