<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\AddUser;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(AddUserCommand::class)]
final readonly class AddUserHandler extends CommandHandler
{
    /**
     * Adds the user.
     */
    public function handle(Actor $actor, AddUserCommand $command): User
    {
        return User::invite(User::ofActor($actor), $command->firstName, $command->lastName, $command->email);
    }
}
