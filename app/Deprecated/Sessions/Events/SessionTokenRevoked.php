<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTokenEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A start token was revoked.
 *
 * @deprecated
 */
final readonly class SessionTokenRevoked implements SessionEvent, SessionTokenEvent
{
    public function __construct(
        public string $tokenId,
    ) {}
}
