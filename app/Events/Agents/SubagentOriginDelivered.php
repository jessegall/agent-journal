<?php

declare(strict_types=1);

namespace App\Events\Agents;

/**
 * A brief, release or outcome reached its agent through an accepted turn.
 */
final readonly class SubagentOriginDelivered implements AgentEvent
{
    public function __construct(public string $originId, public string $jobId) {}
}
