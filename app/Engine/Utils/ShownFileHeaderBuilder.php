<?php

declare(strict_types=1);

namespace App\Engine\Utils;

/**
 * The response headers of a file shown in the browser rather than downloaded.
 */
final class ShownFileHeaderBuilder
{
    /**
     * What an image shown in the page may do: show itself, and run nothing, also when it is a drawing with a script.
     */
    private const string IMAGE_POLICY = "default-src 'none'; style-src 'unsafe-inline'; sandbox";

    /**
     * The headers of the shown file: its type, no guessing of another, and the image policy for an image.
     *
     * @param  string  $mimeType
     * @return array<string, string>
     */
    public static function of(string $mimeType): array
    {
        $headers = [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (str_starts_with($mimeType, 'image/')) {
            $headers['Content-Security-Policy'] = self::IMAGE_POLICY;
        }

        return $headers;
    }
}
