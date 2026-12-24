<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\IntegrationProposal;

/**
 * A proposal is seen by the agent that made it and the user it waits for, and decided by that user alone.
 */
final class IntegrationProposalPolicy
{
    /**
     * Whether the actor may read the proposal.
     */
    public function view(Actor $actor, IntegrationProposal $proposal): bool
    {
        return $proposal->actor_id === $actor->actorId() || $this->update($actor, $proposal);
    }

    /**
     * Whether the actor may approve or deny the proposal.
     */
    public function update(Actor $actor, IntegrationProposal $proposal): bool
    {
        return $proposal->decider_actor_id === $actor->actorId();
    }
}
