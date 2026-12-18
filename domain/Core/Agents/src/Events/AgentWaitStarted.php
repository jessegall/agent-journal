<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent declared that it waits for one of its running commands.
 */
final readonly class AgentWaitStarted implements AgentWaitEvent
{
    /**
     * @param  string  $actorId
     * @param  string  $segmentId
     * @param  string  $command
     * @param  string  $title
     * @param  Option<string>  $inboxId  the inbox the agent works in; none outside one
     */
    public function __construct(
        public string $actorId,
        public string $segmentId,
        public string $command,
        public string $title,
        public Option $inboxId = new None(),
    ) {}
}
