<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session in a project recorded the Git commit and branch its folder was on when it started: both absent for a
 * folder with no Git repository, no commit on an unborn branch, no branch on a detached HEAD.
 *
 * @deprecated
 */
final readonly class SessionGitStartRecorded implements AgentSessionEvent, SessionEvent
{
    public function __construct(
        public string $sessionId,
        public string|null $commit = null,
        public string|null $branch = null,
    ) {}
}
