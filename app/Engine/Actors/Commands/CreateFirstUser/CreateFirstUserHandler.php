<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\CreateFirstUser;

use App\Engine\Actors\Dtos\CreateFirstUser;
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
        $data = CreateFirstUser::from([
            'firstName' => $command->firstName,
            'lastName' => $command->lastName,
            'email' => $command->email,
            'password' => $command->password,
        ]);

        return User::createFirst($data);
    }
}
