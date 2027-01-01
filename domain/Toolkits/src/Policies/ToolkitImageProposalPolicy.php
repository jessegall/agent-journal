<?php

declare(strict_types=1);

namespace Domain\Toolkits\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Toolkits\Models\ToolkitImageProposal;

/**
 * Only a user who may change the image decides about the lines proposed for it, never an agent.
 */
#[DecidesForUsers]
final readonly class ToolkitImageProposalPolicy
{
    public function __construct(private ToolkitImagePolicy $images) {}

    /**
     * Whether the actor may approve or refuse the proposal.
     */
    public function update(Actor $actor, ToolkitImageProposal $proposal): bool
    {
        return new UserActorType()->includes($actor)
            && $this->images->update($actor, $proposal->image)->allowed();
    }
}
