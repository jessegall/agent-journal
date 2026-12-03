<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Contracts\Work\AgentStackEvent;

/**
 * An agent's stack was closed.
 */
final readonly class AgentStackClosed implements AgentEvent, AgentStackEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $stackId,
    ) {}
}
