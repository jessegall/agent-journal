<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteAgentProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\AgentProfile;

/**
 * Removes the assignment of a deleted actor to a profile.
 */
#[Handles(DeleteAgentProfileCommand::class)]
final readonly class DeleteAgentProfileHandler extends CommandHandler
{
    /**
     * Deletes the assignment when the actor had one.
     */
    public function handle(DeleteAgentProfileCommand $command): void
    {
        AgentProfile::deleteForActorId($command->actorId);
    }
}
