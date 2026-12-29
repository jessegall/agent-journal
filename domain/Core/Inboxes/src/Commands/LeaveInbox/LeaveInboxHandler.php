<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\LeaveInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(LeaveInboxCommand::class)]
final readonly class LeaveInboxHandler extends CommandHandler
{
    /**
     * Removes the actor from the inbox's members.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->removeMember($actor);

        return $inbox;
    }
}
