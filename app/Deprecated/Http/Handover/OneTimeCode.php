<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Handover;

use Illuminate\Container\Attributes\Config;
use SensitiveParameter;

/**
 * The one-time code a script fetched by one line hands something to the journal with: fresh random bytes per request,
 * of which the journal keeps only a keyed digest, so a stored row never holds a code that could be replayed.
 *
 * @deprecated
 */
final readonly class OneTimeCode
{
    /**
     * A code as it appears in its script's address: 32 random bytes in base64url, unpadded.
     */
    public const string PATTERN = '[A-Za-z0-9_-]{43}';

    /**
     * Keeps the codes' digests apart from every other use of the application key.
     */
    private const string PURPOSE = 'one-time-code';

    public function __construct(
        #[Config('app.key'), SensitiveParameter]
        private string $applicationKey,
    ) {}

    /**
     * A new code, shown to the owner once and never stored.
     */
    public function make(): string
    {
        $encoded = base64_encode(random_bytes(32));
        $urlCode = strtr($encoded, '+/', '-_');

        return rtrim($urlCode, '=');
    }

    /**
     * The digest the journal keeps of a code and finds its request by.
     */
    public function digestOf(#[SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $code, self::PURPOSE.'|'.$this->applicationKey);
    }
}
