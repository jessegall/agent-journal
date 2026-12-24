<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\DeleteUser;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(DeleteUserCommand::class)]
final readonly class DeleteUserHandler extends CommandHandler
{
    /**
     * Deletes the user.
     */
    public function handle(DeleteUserCommand $command, Actor $actor): null
    {
        $user = User::query()->findOrFail($command->userId);

        $user->deleteBy(User::ofActor($actor));

        return null;
    }
}
