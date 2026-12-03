<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\States\Engine\Contracts\Work\AgentStackEvent;
use App\States\Events\EngineEvent;

/**
 * An agent's stack was started for a session with its first frames.
 */
final readonly class AgentStackStarted implements AgentStackEvent, EngineEvent
{
    public function __construct(
        public string $stackId,
    ) {}
}
