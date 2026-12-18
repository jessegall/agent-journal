<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\ComparePublication;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Data\ComparePublicationData;
use App\Engine\Publishing\Models\AgentPublication;

#[Handles(ComparePublicationCommand::class)]
final readonly class ComparePublicationHandler extends CommandHandler
{
    /**
     * Compares the agent's publication with the digest.
     */
    public function handle(ComparePublicationCommand $command): AgentPublication
    {
        $publication = AgentPublication::query()->forActor($command->actorId)->firstOrFail();

        $publication->compareWith(ComparePublicationData::from(['currentDigest' => $command->currentDigest]));

        return $publication;
    }
}
