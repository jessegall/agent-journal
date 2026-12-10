<?php

declare(strict_types=1);

namespace App\Access\Commands\RegisterUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Attributes\Atomic;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Makes the account and its default inbox in one transaction.
 */
final readonly class RegisterUserHandler extends AccessCommandHandler
{
    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, User>
     */
    public function handle(RegisterUserCommand $command): Generator
    {
        $user = User::create($command->name, $command->email, $command->password);

        yield new ProvisionActorInboxCommand(ActorReference::of($user), $user->name);

        return $user;
    }
}
