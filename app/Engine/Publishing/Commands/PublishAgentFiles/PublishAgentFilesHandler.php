<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\PublishAgentFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Models\AgentPublication;
use Generator;

#[Handles(PublishAgentFilesCommand::class)]
final readonly class PublishAgentFilesHandler extends CommandHandler
{
    /**
     * Records the new delivery of each agent's publication and installs it after the commit.
     *
     * @param  PublishAgentFilesCommand  $command
     * @return Generator<int, InstallAgentPublication, mixed, list<AgentPublication>>
     */
    public function handle(PublishAgentFilesCommand $command): Generator
    {
        $publications = AgentPublication::query()->ofActors($command->actorIds)->get()->all();

        foreach ($publications as $publication) {
            $publication->requestDelivery();

            yield new InstallAgentPublication($publication->actor_id, $publication->requested_number);
        }

        return $publications;
    }
}
