<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about one session, which names it: a state of that session's stack listens to it, a state of another
 * stack does not.
 *
 * @deprecated
 */
interface SessionFact extends Event
{
    public string $sessionId { get; }
}
