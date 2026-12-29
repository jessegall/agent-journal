<?php

declare(strict_types=1);

namespace Tests\Fixtures\OutsideWork\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;

/**
 * A handler that seals inside its transaction.
 */
final readonly class SealNowHandler
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Seals the key.
     */
    public function handle(string $key): string
    {
        return $this->secrets->seal($key, 'owner');
    }
}
