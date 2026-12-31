<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Keeps what another domain has to keep of a deleted agent, in the transaction that deletes it.
 */
interface DeletedAgentExtension
{
    /**
     * The commands that keep it for the deleted agent with this actor.
     *
     * @param  string  $actorId
     * @param  list<string>  $childActorIds  the actors of its child agents
     * @param  Option<string>  $parentActorId  the actor of its parent; none for an agent without one
     * @return list<BusMessage>
     */
    public function commandsFor(string $actorId, array $childActorIds, Option $parentActorId = new None()): array;
}
