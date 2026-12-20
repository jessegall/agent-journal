<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

/**
 * The headers of a request only the journal itself sets.
 */
final readonly class ReservedHeaderRegistry
{
    /**
     * Headers that say how the request travels, so no spec and no argument names one.
     */
    private const array RESERVED = [
        'accept',
        'accept-encoding',
        'connection',
        'content-encoding',
        'content-length',
        'content-type',
        'cookie',
        'expect',
        'forwarded',
        'host',
        'keep-alive',
        'proxy-authorization',
        'proxy-connection',
        'te',
        'trailer',
        'transfer-encoding',
        'upgrade',
        'via',
    ];

    /**
     * Whether only the journal sets the header.
     */
    public static function isReserved(string $name): bool
    {
        $lowered = strtolower($name);

        return in_array($lowered, self::RESERVED, true) || str_starts_with($lowered, 'x-forwarded-');
    }
}
