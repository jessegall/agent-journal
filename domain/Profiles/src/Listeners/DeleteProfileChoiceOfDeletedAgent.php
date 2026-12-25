<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Profiles\Models\AgentProfile;
use Domain\Profiles\Models\Profile;

/**
 * Takes a deleted agent off the profile it worked by.
 */
final readonly class DeleteProfileChoiceOfDeletedAgent
{
    /**
     * Deletes the choice; the profile stays.
     */
    public function handle(AgentDeleted $deleted): void
    {
        AgentProfile::queryUnder(Profile::query())->forActorId($deleted->actorId)->delete();
    }
}
