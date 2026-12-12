<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\ConfirmTwoStep;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(ConfirmTwoStepCommand::class)]
final readonly class ConfirmTwoStepHandler extends CommandHandler
{
    /**
     * Turns two-step sign-in on for the user.
     */
    public function handle(Actor $actor): User
    {
        $user = User::ofActor($actor);

        $user->confirmTwoStep();

        return $user;
    }
}
