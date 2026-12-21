<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\ChangeUserRole;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Models\User;

#[Handles(ChangeUserRoleCommand::class)]
final readonly class ChangeUserRoleHandler extends CommandHandler
{
    /**
     * Gives the user the role.
     */
    public function handle(Actor $actor, ChangeUserRoleCommand $command): User
    {
        $user = User::query()->findOrFail($command->userId);

        $user->changeRole(User::ofActor($actor), $command->isOwner);

        return $user;
    }
}
