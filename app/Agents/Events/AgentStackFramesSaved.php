<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\States\Engine\Contracts\Work\AgentStackEvent;
use App\States\Events\EngineEvent;

/**
 * An agent's stack saved its frames.
 */
final readonly class AgentStackFramesSaved implements AgentStackEvent, EngineEvent
{
    public function __construct(
        public string $stackId,
    ) {}
}
