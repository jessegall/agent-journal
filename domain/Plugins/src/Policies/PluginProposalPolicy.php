<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Models\PluginProposal;

/**
 * Who may propose a plugin, and who decides about it.
 */
#[DecidesForUsers]
final class PluginProposalPolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may propose a plugin: anyone, as nothing of it is on before an owner approves it.
     */
    public function create(Actor $actor): bool
    {
        return true;
    }

    /**
     * Whether the actor may load, approve or refuse the proposal.
     */
    public function update(Actor $actor, PluginProposal $proposal): bool
    {
        return $this->owners->includes($actor);
    }
}
