<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Actions\OfferedAction;

/**
 * Closes actions its chats allow to an agent, and never opens one.
 */
interface ActionLimit
{
    /**
     * Those of the actions the agent may still use, each as it may use it.
     *
     * @param  string  $actorId
     * @param  list<OfferedAction>  $offers
     * @return list<OfferedAction>
     */
    public function keep(string $actorId, array $offers): array;
}
