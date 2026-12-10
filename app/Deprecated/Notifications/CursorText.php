<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

/**
 * The text a notification cursor travels as: its parts joined by dots, base64 written safe for a URL.
 *
 * @deprecated
 */
final readonly class CursorText
{
    /**
     * @param  list<string|int>  $pieces
     */
    public static function of(array $pieces): string
    {
        $joined = implode('.', $pieces);
        $encoded = base64_encode($joined);
        $urlSafe = strtr($encoded, '+/', '-_');

        return rtrim($urlSafe, '=');
    }

    /**
     * The parts the text holds; none when it is no cursor text at all.
     *
     * @return list<string>
     */
    public static function piecesOf(string $text): array
    {
        $decoded = base64_decode(strtr($text, '-_', '+/'), true);

        if ($decoded === false) {
            return [];
        }

        return explode('.', $decoded);
    }
}
