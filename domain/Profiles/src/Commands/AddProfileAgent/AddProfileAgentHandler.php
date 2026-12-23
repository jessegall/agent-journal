<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Profiles\Models\Profile;

#[Handles(AddProfileAgentCommand::class)]
final readonly class AddProfileAgentHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Takes the agent off the profile it had and puts it on this one.
     */
    public function handle(AddProfileAgentCommand $command, Profile $profile, Actor $agentActor, Actor $actor): Profile
    {
        $newestRun = $this->runs->newestRunOf($command->agentActorId);

        foreach (Profile::query()->forAgent($command->agentActorId)->get() as $previous) {
            $previous->removeAgent($agentActor);
        }

        $profile->addAgent($actor, $agentActor, $newestRun);

        return $profile;
    }
}
