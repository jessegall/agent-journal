<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Connections\Contracts\IntegrationFailure;
use RuntimeException;
use Throwable;

/**
 * A borrow that has no usable grant right now: the account needs a new Connect, or a renewal failed or lost its claim
 * and the next borrow tries again.
 */
final class IntegrationRefreshPending extends RuntimeException implements IntegrationFailure
{
    public static function reconnect(): self
    {
        return new self('This account needs to be connected again before it can be used.');
    }

    public static function after(Throwable $failure): self
    {
        $reason = 'Renewing the account\'s access failed; it is tried again on the next use.';

        return new self($reason, previous: $failure);
    }

    public static function lost(): self
    {
        return new self('The account changed while its access was renewed; use it again.');
    }

    public static function notUsable(): self
    {
        return new self('This account is not connected, or not allowed to do this.');
    }
}
