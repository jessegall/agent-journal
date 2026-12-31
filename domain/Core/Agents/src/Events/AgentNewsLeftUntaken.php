<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * An agent that is connected and runs no turn has taken none of its news for too long.
 */
final readonly class AgentNewsLeftUntaken implements AgentEvent, AgentNewsEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  int  $count  how many things wait
     * @param  CarbonImmutable  $since  when the oldest of them was given
     * @param  bool  $isToldToOwner  whether its user is to be notified, not only shown
     * @param  Option<string>  $ownerActorId  the user it works for; none for an agent no user owns
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
        public int $count,
        public CarbonImmutable $since,
        public bool $isToldToOwner,
        public Option $ownerActorId = new None(),
    ) {}
}
