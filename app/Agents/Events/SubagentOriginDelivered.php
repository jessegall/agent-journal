<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A brief, release or outcome reached its agent through an accepted turn.
 */
final readonly class SubagentOriginDelivered implements AgentActivityUpdate, AgentEvent
{
    public function __construct(public string $originId, public string $jobId) {}
}
