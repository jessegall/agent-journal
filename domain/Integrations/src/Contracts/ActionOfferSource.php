<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Actions\OfferedAction;

/**
 * Names actions an agent may use beside those of the services the owners of its chats connected, such as what its
 * profile allows.
 */
interface ActionOfferSource
{
    /**
     * The actions it offers the agent, each of a service that is still connected.
     *
     * @param  string  $actorId
     * @return list<OfferedAction>
     */
    public function offersTo(string $actorId): array;
}
