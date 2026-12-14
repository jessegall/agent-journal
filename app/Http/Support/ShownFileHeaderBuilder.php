<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Enums\FilePreviewType;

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
     * The headers of a shown file of the mime type: its type, no guessing of another, and the image policy for an image.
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

        if (FilePreviewType::isImage($mimeType)) {
            $headers['Content-Security-Policy'] = self::IMAGE_POLICY;
        }

        return $headers;
    }
}
