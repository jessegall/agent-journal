<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Deprecated\Shell\Enums\RequestStatus;
use RuntimeException;

/**
 * A command request was asked to move to a state its current state does not lead to; the message names what is owed.
 *
 * @deprecated
 */
final class RequestTransitionRefused extends RuntimeException
{
    public static function from(RequestStatus $status, RequestStatus $next, string $owed): self
    {
        return new self("A request that is {$status->value} cannot become {$next->value}: {$owed}");
    }
}
