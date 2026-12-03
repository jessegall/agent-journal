<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\States\Engine\Contracts\Work\AgentStackEvent;
use App\States\Events\EngineEvent;

/**
 * An agent's stack was held so its fault can be looked into.
 */
final readonly class AgentStackHeldForInvestigation implements AgentStackEvent, EngineEvent
{
    public function __construct(
        public string $stackId,
    ) {}
}
