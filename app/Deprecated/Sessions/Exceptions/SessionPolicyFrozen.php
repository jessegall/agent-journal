<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use LogicException;

/**
 * A session's policy is frozen at its start; nothing changes it afterwards.
 *
 * @deprecated
 */
final class SessionPolicyFrozen extends LogicException
{
    public static function forSession(string $sessionId): self
    {
        return new self("The policy of session {$sessionId} was frozen at its start and cannot change.");
    }
}
