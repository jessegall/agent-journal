<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Commands\CreateActor;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Actors\Models\Actor;

#[Handles(CreateActorCommand::class)]
final readonly class CreateActorHandler extends CommandHandler
{
    /**
     * Creates the actor.
     */
    public function handle(): Actor
    {
        return Actor::create();
    }
}
