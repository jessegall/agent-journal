<?php

declare(strict_types=1);

namespace App\Access\Commands\DisableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Locks the account, disables it, then the user leaves every inbox it departs in the same transaction.
 */
#[AtomicChildren('Disabling the account includes leaving its inboxes.')]
final readonly class DisableUserHandler extends AccessCommandHandler
{
    /**
     * @return Generator<int, EndActorInboxParticipationCommand, null, null>
     */
    public function handle(DisableUserCommand $command): Generator
    {
        $user = User::locked()->findOrFail($command->userId);
        $user->disable(CarbonImmutable::now());

        yield new EndActorInboxParticipationCommand(ActorReference::of($user));

        return null;
    }
}
