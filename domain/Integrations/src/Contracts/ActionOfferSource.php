<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Dto\TurnChats;

/**
 * Names actions an agent may use beside those of the services the owners of its chats connected, such as what its
 * profile allows.
 */
interface ActionOfferSource
{
    /**
     * The actions it offers the agent in a turn that counts for the chats, each of a service that is still connected.
     *
     * @param  string  $actorId
     * @param  TurnChats  $chats
     * @return list<OfferedAction>
     */
    public function offersTo(string $actorId, TurnChats $chats): array;
}
