<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\IntegrationChange;

/**
 * Who decides about a change an agent asks for: the person whose account makes it.
 */
final class IntegrationChangePolicy
{
    /**
     * Whether the actor may allow or refuse the change.
     */
    public function update(Actor $actor, IntegrationChange $change): bool
    {
        return $change->getAccount()->isOwnedBy($actor);
    }
}
