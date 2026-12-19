<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use Domain\Core\Inboxes\Contracts\PreviewableUpload;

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
     * @param  PreviewableUpload  $file
     * @return array<string, string>
     */
    public static function of(PreviewableUpload $file): array
    {
        $headers = [
            'Content-Type' => $file->mimeType(),
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($file->isImage()) {
            $headers['Content-Security-Policy'] = self::IMAGE_POLICY;
        }

        return $headers;
    }
}
