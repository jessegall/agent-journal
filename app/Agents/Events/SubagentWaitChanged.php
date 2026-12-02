<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A parent's wait on its children was armed anew or released at a revision.
 */
final readonly class SubagentWaitChanged implements AgentActivityUpdate, AgentEvent
{
    public function __construct(
        public string $waitId,
        public string $assignmentId,
        public string $parentWorkId,
        public int $revision,
    ) {}
}
