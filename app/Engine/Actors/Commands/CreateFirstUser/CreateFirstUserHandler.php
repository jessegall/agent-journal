<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\CreateFirstUser;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(CreateFirstUserCommand::class)]
final readonly class CreateFirstUserHandler extends CommandHandler
{
    /**
     * Creates the user.
     */
    public function handle(CreateFirstUserCommand $command): User
    {
        return User::createFirst($command->firstName, $command->lastName, $command->email, $command->password);
    }
}
