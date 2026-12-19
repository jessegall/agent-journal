<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(SignBoxCommand::class)]
final readonly class SignBoxHandler extends CommandHandler
{
    /**
     * Gives the id of the actor that signed.
     */
    public function handle(Actor $actor): string
    {
        return $actor->actorId();
    }
}
