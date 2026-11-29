<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * A provider answer the journal cannot accept during a Connect: the reason is a fixed safe text, never the answer.
 */
final class IntegrationExchangeFailed extends RuntimeException
{
    public static function tokenRefused(int $status): self
    {
        return new self("The provider refused the authorization code (HTTP {$status}).");
    }

    public static function unexpectedAnswer(string $what): self
    {
        return new self("The provider's answer holds no {$what}.");
    }

    public static function identityUnreadable(): self
    {
        return new self('The provider did not say whose account this is.');
    }
}
