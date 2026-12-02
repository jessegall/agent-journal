<?php

declare(strict_types=1);

namespace App\Events\Agents;

/**
 * A parent's wait on its children was armed anew or released at a revision.
 */
final readonly class SubagentWaitChanged implements AgentEvent
{
    public function __construct(
        public string $waitId,
        public string $assignmentId,
        public string $parentWorkId,
        public int $revision,
    ) {}
}
