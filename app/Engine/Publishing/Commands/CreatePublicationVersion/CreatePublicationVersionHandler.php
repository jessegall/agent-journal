<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreatePublicationVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Dto\PublicationDelivery;
use App\Engine\Publishing\Models\AgentPublication;

#[Handles(CreatePublicationVersionCommand::class)]
final readonly class CreatePublicationVersionHandler extends CommandHandler
{
    /**
     * The agent's publication, with the version that holds the files in use when it was the delivery requested last.
     */
    public function handle(
        CreatePublicationVersionCommand $command,
        Actor $actor,
        CreatePublicationVersionData $data,
    ): AgentPublication {
        $existing = AgentPublication::query()->forActor($command->actorId)->option();
        $publication = $existing->getOrCall(static fn (): AgentPublication => AgentPublication::create($actor));

        $delivery = PublicationDelivery::of($command->requestNumber, $command->mode);

        $publication->createVersion($delivery, $data);

        return $publication;
    }
}
