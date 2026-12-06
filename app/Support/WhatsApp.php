<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Click-to-chat links: the staff member's own WhatsApp opens with the text filled in; nothing is sent automatically. */
class WhatsApp
{
    /** wa.me link, or null when the phone number is missing or too short to be real. */
    public static function link(?string $phone, string $text): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) < 9) {
            return null;
        }
        // Indonesian numbers: 08xx -> 628xx
        $number = Str::startsWith($digits, '0') ? '62' . substr($digits, 1) : $digits;

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }
}
