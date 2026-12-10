<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\States\Engine\Contracts\Work\AgentStackEvent;

/**
 * An agent's stack saved its frames.
 *
 * @deprecated
 */
final readonly class AgentStackFramesSaved implements AgentEvent, AgentStackEvent
{
    public function __construct(
        public string $stackId,
    ) {}
}
