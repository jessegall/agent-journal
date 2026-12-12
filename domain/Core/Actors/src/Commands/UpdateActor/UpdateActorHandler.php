<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Commands\UpdateActor;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;

#[Handles(UpdateActorCommand::class)]
final readonly class UpdateActorHandler extends CommandHandler
{
    /**
     * Gives the actor its name.
     */
    public function handle(Actor $namedActor, UpdateActorData $data): Actor
    {
        $namedActor->updateWith($data);

        return $namedActor;
    }
}
