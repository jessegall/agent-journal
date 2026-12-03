<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentJobEvent;

/**
 * A delegated job's child session opened, so no start is due any more.
 */
final readonly class SubagentJobSessionOpened implements AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId) {}
}
