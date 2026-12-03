<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Contracts\Work\AgentStackEvent;

/**
 * An agent's stack was started for a session with its first frames.
 */
final readonly class AgentStackStarted implements AgentEvent, AgentStackEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $stackId,
    ) {}
}
