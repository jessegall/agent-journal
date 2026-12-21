<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Listeners;

use App\Engine\Actors\Models\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Events\UserDeleted;
use App\Models\User;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Gives the owner who deleted a user the chats that no user is left in, so nothing in them is lost.
 */
final readonly class GiveChatsOfDeletedUser
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the owner a member of each of those chats.
     */
    public function handle(UserDeleted $deleted): void
    {
        $deletedActor = Actor::query()->findOrFail($deleted->userId);
        $userIds = User::query()->pluck('id')->all();

        foreach (Inbox::query()->withMember($deletedActor)->with('members')->lazyById() as $inbox) {
            if (array_intersect($inbox->memberActorIds(), $userIds) === []) {
                $this->commands->dispatch(new AddInboxMemberCommand($inbox->id, $deleted->ownerId));
            }
        }
    }
}
