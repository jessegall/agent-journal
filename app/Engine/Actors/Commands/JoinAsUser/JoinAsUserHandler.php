<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\JoinAsUser;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(JoinAsUserCommand::class)]
final readonly class JoinAsUserHandler extends CommandHandler
{
    /**
     * Keeps the password and lets the user in.
     */
    public function handle(JoinAsUserCommand $command): User
    {
        $user = User::query()->lockForUpdate()->findOrFail($command->userId);

        $user->join($command->password);

        return $user;
    }
}
