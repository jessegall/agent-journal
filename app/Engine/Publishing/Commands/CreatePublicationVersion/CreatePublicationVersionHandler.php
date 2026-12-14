<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreatePublicationVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Publishing\Models\PublicationVersion;

#[Handles(CreatePublicationVersionCommand::class)]
final readonly class CreatePublicationVersionHandler extends CommandHandler
{
    /**
     * The version that holds the files.
     */
    public function handle(
        CreatePublicationVersionCommand $command,
        Actor $actor,
        CreatePublicationVersionData $data,
    ): PublicationVersion {
        $existing = AgentPublication::query()->ofActor($command->actorId)->option();
        $publication = $existing->getOrCall(static fn (): AgentPublication => AgentPublication::create($actor));

        return $publication->createVersion($data);
    }
}
