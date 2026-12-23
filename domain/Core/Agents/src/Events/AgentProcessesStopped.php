<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Every background process of an agent was stopped at once.
 */
final readonly class AgentProcessesStopped implements AgentEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $stopperActorId  who stopped them, which may be the agent itself
     * @param  string  $subject  what the agent started the last of them for, such as an inbox
     * @param  array<string, string>  $labels  the name and number of each, by its id
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $stopperActorId,
        public string $subject,
        public array $labels,
    ) {}
}
