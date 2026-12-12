<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Exceptions;

use RuntimeException;

/**
 * Refuses a provider key no account provider is stored under.
 */
final class AccountProviderMissing extends RuntimeException
{
    /**
     * The refusal for a key no provider is listed under.
     */
    public static function forKey(string $key): self
    {
        return new self("No account provider is stored under the key {$key}.");
    }
}
