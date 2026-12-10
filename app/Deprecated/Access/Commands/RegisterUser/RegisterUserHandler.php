<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\RegisterUser;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use Generator;
use App\Deprecated\Access\Commands\RegisterUser\RegisterUserCommand;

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
