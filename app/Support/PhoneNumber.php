<?php

namespace App\Support;

use IntlChar;

class PhoneNumber
{
    public static function internationalMobile(string $number): ?string
    {
        if (! preg_match('/\A[+\p{Nd}(). -]+\z/u', trim($number))) {
            return null;
        }

        $number = self::dialString($number);
        if (preg_match('/\A(?:\+98|0098|98|0)?(9[0-9]{9})\z/', $number, $parts)) {
            return '+98'.$parts[1];
        }

        return preg_match('/\A\+[1-9][0-9]{7,14}\z/', $number) ? $number : null;
    }

    public static function dialString(string $number): string
    {
        $digits = preg_replace_callback('/\p{Nd}/u', fn (array $match): string => (string) IntlChar::digit($match[0]), $number);

        return preg_replace('/[^+0-9]/', '', $digits);
    }
}
