<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\UpdateAgentPublication;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Engine\Publishing\Models\AgentPublication;

#[Handles(UpdateAgentPublicationCommand::class)]
final readonly class UpdateAgentPublicationHandler extends CommandHandler
{
    /**
     * Records the failure on the agent's publication.
     */
    public function handle(UpdateAgentPublicationCommand $command, UpdateAgentPublicationData $data): AgentPublication
    {
        $publication = AgentPublication::query()->forActor($command->actorId)->firstOrFail();

        $publication->updateWith($data);

        return $publication;
    }
}
