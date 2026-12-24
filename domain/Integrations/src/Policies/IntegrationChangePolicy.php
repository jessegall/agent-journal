<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\IntegrationChange;

/**
 * A change an agent asks for is seen by that agent and decided by the person whose account makes it.
 */
final class IntegrationChangePolicy
{
    /**
     * Whether the actor may read the change.
     */
    public function view(Actor $actor, IntegrationChange $change): bool
    {
        return $change->actor_id === $actor->actorId() || $this->update($actor, $change);
    }

    /**
     * Whether the actor may allow or refuse the change.
     */
    public function update(Actor $actor, IntegrationChange $change): bool
    {
        return $change->getAccount()->isOwnedBy($actor);
    }
}
