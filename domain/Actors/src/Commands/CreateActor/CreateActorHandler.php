<?php

declare(strict_types=1);

namespace Domain\Actors\Commands\CreateActor;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Actors\Models\Actor;

#[Handles(CreateActorCommand::class)]
final readonly class CreateActorHandler extends CommandHandler
{
    public function handle(): Actor
    {
        return Actor::create();
    }
}
