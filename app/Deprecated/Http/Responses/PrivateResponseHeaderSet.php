<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses;

/**
 * The headers of an answer a listener for outsiders gives, the share listener and the integration callback listener
 * alike: never stored, no referrer, no frames, no indexing and a strict content policy.
 *
 * @deprecated
 */
final class PrivateResponseHeaderSet
{
    /**
     * The Cache-Control of a journal read the browser must neither store nor share, such as a panel or a receipt.
     */
    public const string NOT_STORED = 'no-store, private';

    public const array HEADERS = [
        'Cache-Control' => 'no-store',
        'Referrer-Policy' => 'no-referrer',
        'Content-Security-Policy' => "default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        'X-Frame-Options' => 'DENY',
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        'X-Content-Type-Options' => 'nosniff',
    ];
}
