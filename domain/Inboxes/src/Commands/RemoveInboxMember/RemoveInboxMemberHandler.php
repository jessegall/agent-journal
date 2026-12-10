<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\RemoveInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Models\Inbox;

#[Handles(RemoveInboxMemberCommand::class)]
final readonly class RemoveInboxMemberHandler extends CommandHandler
{
    /**
     * Removes the actor from the inbox's members.
     */
    public function handle(Inbox $inbox, Actor $member): Inbox
    {
        $inbox->removeMember($member);

        return $inbox;
    }
}
