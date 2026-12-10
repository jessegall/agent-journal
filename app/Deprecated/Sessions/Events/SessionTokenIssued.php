<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTokenEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session was given its start token.
 *
 * @deprecated
 */
final readonly class SessionTokenIssued implements SessionEvent, SessionTokenEvent
{
    public function __construct(
        public string $tokenId,
        public string $sessionId,
    ) {}
}
