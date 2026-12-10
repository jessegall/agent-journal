<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * An event about one session's skills: every one of them names the session.
 *
 * @deprecated
 */
interface SkillSessionEvent extends Event
{
    public string $sessionId { get; }
}
