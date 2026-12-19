<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\PublishAgentFiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Models\AgentPublication;
use Generator;

#[Handles(PublishAgentFilesCommand::class)]
final readonly class PublishAgentFilesHandler extends CommandHandler
{
    /**
     * Records the new delivery of each agent's publication, made the first time, and installs it after the commit.
     *
     * @param  PublishAgentFilesCommand  $command
     * @param  list<Actor>  $actors
     * @return Generator<int, InstallAgentPublication, mixed, list<AgentPublication>>
     */
    public function handle(PublishAgentFilesCommand $command, array $actors): Generator
    {
        $existing = AgentPublication::query()->forActors($command->actorIds)->get()->keyBy('actor_id');
        $publications = [];

        foreach ($actors as $actor) {
            $publication = $existing->get($actor->actorId()) ?? AgentPublication::create($actor);

            $publications[] = $publication;

            $publication->requestDelivery();

            yield new InstallAgentPublication($publication->actor_id, $publication->requested_number, $command->mode);
        }

        return $publications;
    }
}
