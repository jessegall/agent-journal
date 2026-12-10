<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTokenEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A start token was replaced: the old one stopped working at once.
 *
 * @deprecated
 */
final readonly class SessionTokenRotated implements SessionEvent, SessionTokenEvent
{
    public function __construct(
        public string $tokenId,
    ) {}
}
