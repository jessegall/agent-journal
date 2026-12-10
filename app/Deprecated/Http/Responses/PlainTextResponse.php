<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses;

use Illuminate\Http\Response;

/**
 * An answer a script on the owner's machine reads as plain text, never kept by a cache.
 *
 * @deprecated
 */
final class PlainTextResponse extends Response
{
    public function __construct(string $text, int $status = self::HTTP_OK)
    {
        parent::__construct($text, $status, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
