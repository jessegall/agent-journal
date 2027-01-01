<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent shown as taking no news is no longer shown so.
 */
final readonly class AgentNewsTakenAgain implements AgentEvent, AgentNewsEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  Option<string>  $ownerActorId  the user it works for; none for an agent no user owns
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public Option $ownerActorId = new None(),
    ) {}
}
