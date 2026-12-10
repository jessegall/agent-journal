<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\DisableUser;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use App\Deprecated\Access\Commands\DisableUser\DisableUserCommand;

/**
 * Locks the account, disables it, then the user leaves every inbox it departs in the same transaction.
 *
 * @deprecated
 */
#[Atomic]
final readonly class DisableUserHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private UserResolver $user,

    ) {}

    /**
     * @return Generator<int, EndActorInboxParticipationCommand, null, void>
     */
    public function handle(DisableUserCommand $command): Generator
    {
        $user = $this->user->withEmail($command->email)->resolve();

        $user->disable(CarbonImmutable::now());

        yield new EndActorInboxParticipationCommand(ActorReference::of($user));
    }
}
