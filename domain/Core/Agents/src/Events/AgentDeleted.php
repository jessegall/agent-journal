<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent was deleted; its actor stays.
 */
final readonly class AgentDeleted implements AgentChangeEvent, AgentDeletionEvent, AgentEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  list<string>  $childActorIds  the actors of the agents it started
     * @param  Option<string>  $parentActorId  the actor of the agent that started it; none for one no other started
     * @param  Option<string>  $originSubject  what it was started in, such as a chat; none for one no other started
     * @param  Option<string>  $deletedChatId  the chat that caused the deletion, when there was one
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public array $childActorIds,
        public Option $parentActorId = new None(),
        public Option $originSubject = new None(),
        public Option $deletedChatId = new None(),
    ) {}
}
