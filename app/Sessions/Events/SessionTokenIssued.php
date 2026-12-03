<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTokenEvent;

/**
 * A session was given its start token.
 */
final readonly class SessionTokenIssued implements SessionEvent, SessionTokenEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $tokenId,
        public string $sessionId,
    ) {}
}
