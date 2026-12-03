<?php

declare(strict_types=1);

namespace App\Access\Commands\DisableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Inboxes\Contracts\InboxParticipationEnding;
use Carbon\CarbonImmutable;

/**
 * Locks the account, disables it, then ends every inbox of the user in the same transaction.
 */
final readonly class DisableUserHandler extends AccessCommandHandler
{
    public function __construct(private InboxParticipationEnding $inboxes) {}

    public function handle(DisableUserCommand $command): void
    {
        $user = User::findLockedById($command->userId);
        $user->disable(CarbonImmutable::now());
        $this->inboxes->endEverywhere(ActorReference::of($user));
    }
}
