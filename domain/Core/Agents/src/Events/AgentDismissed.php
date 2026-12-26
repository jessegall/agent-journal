<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A child agent was taken out of the lists.
 */
final readonly class AgentDismissed extends AgentUpdated
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  Option<string>  $parentActorId  the actor of the agent that started it
     */
    public function __construct(
        string $agentId,
        string $actorId,
        int $number,
        string $name,
        public Option $parentActorId = new None(),
    ) {
        parent::__construct($agentId, $actorId, $number, $name);
    }
}
