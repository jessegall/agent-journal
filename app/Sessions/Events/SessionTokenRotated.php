<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionTokenEvent;

/**
 * A start token was replaced: the old one stopped working at once.
 */
final readonly class SessionTokenRotated implements SessionEvent, SessionTokenEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $tokenId,
    ) {}
}
