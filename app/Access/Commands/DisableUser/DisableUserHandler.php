<?php

declare(strict_types=1);

namespace App\Access\Commands\DisableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Locks the account, disables it, then the user leaves every inbox it departs in the same transaction.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(User::class, [
    new IdScope(new EntryValue('command.userId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('Disabling the account includes leaving its inboxes.')]
final readonly class DisableUserHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private UserResolver $user,

    ) {}

    /**
     * @return Generator<int, EndActorInboxParticipationCommand, null, null>
     */
    public function handle(DisableUserCommand $command): Generator
    {
        $user = $this->user->resolve();
        $user->disable(CarbonImmutable::now());

        yield new EndActorInboxParticipationCommand(ActorReference::of($user));

        return null;
    }
}
