<?php

declare(strict_types=1);

namespace App\Projects\Support;

use Illuminate\Container\Attributes\Config;
use SensitiveParameter;

/**
 * The one-time code a folder's script reports with: fresh random bytes per request, of which the journal keeps only a
 * keyed digest, so a stored row never holds a code that could be replayed.
 */
final readonly class FolderReportCode
{
    /**
     * A code as it appears in its folder script's address: 32 random bytes in base64url, unpadded.
     */
    public const string PATTERN = '[A-Za-z0-9_-]{43}';

    /**
     * Keeps the codes' digests apart from every other use of the application key.
     */
    private const string PURPOSE = 'project-export-attempt';

    public function __construct(
        #[Config('app.key'), SensitiveParameter]
        private string $applicationKey,
    ) {}

    /**
     * A new code, shown to the owner once and never stored.
     */
    public function make(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    /**
     * The digest the journal keeps of a code and finds its request by.
     */
    public function digestOf(#[SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $code, self::PURPOSE.'|'.$this->applicationKey);
    }
}
