<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Profiles\Models\Profile;

#[Handles(AddProfileAgentCommand::class)]
final readonly class AddProfileAgentHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Puts the agent on the profile; one that works by it already stays on it.
     */
    public function handle(AddProfileAgentCommand $command, Profile $profile, Actor $agentActor, Actor $actor): Profile
    {
        $current = Profile::query()->forAgent($command->agentActorId)->option();

        if ($current->filter($profile->is(...))->isDefined()) {
            return $profile;
        }

        $newestRun = $this->runs->findFirst(DriverRunFilters::byActors($command->agentActorId));

        $profile->addAgent($actor, $agentActor, $current, $newestRun);

        return $profile;
    }
}
