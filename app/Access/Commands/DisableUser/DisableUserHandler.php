<?php

declare(strict_types=1);

namespace App\Access\Commands\DisableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Locks the account, disables it, then the user leaves every inbox it departs in the same transaction.
 */
#[Atomic]
final readonly class DisableUserHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(UserResolver::WITH_EMAIL, 'email')]
        private UserResolver $user,

    ) {}

    /**
     * @return Generator<int, EndActorInboxParticipationCommand, null, void>
     */
    public function handle(DisableUserCommand $command): Generator
    {
        $user = $this->user->resolve();

        $user->disable(CarbonImmutable::now());

        yield new EndActorInboxParticipationCommand(ActorReference::of($user));
    }
}
