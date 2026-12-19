<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(SignBoxAsUserCommand::class)]
final readonly class SignBoxAsUserHandler extends CommandHandler
{
    /**
     * Gives the id of the user that signed.
     */
    public function handle(Actor $actor): string
    {
        return $actor->actorId();
    }
}
