<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Connections\Contracts\IntegrationFailure;
use RuntimeException;

/**
 * A provider answer the journal cannot accept during a Connect: the reason is a fixed safe text, never the answer.
 */
final class IntegrationExchangeFailed extends RuntimeException implements IntegrationFailure
{
    public static function tokenRefused(int $status): self
    {
        return new self("The provider refused the request (HTTP {$status}).", $status);
    }

    /**
     * The provider refused the grant itself: it will not renew, and the account needs a new Connect.
     */
    public static function grantRefused(int $status): self
    {
        $reason = "The provider no longer accepts this grant (HTTP {$status}); connect the account again.";

        return new self($reason, $status);
    }

    public function isFinal(): bool
    {
        return $this->getCode() === 400 || $this->getCode() === 401;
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
