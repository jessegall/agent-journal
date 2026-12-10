<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionTokenEvent;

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
