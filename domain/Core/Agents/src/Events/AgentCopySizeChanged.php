<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent's own copy of a project takes another number of bytes, or is gone.
 */
final readonly class AgentCopySizeChanged implements AgentCopyEvent, AgentEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  Option<int>  $bytes
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public Option $bytes = new None(),
    ) {}
}
