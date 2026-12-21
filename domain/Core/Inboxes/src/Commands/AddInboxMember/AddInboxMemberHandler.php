<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(AddInboxMemberCommand::class)]
final readonly class AddInboxMemberHandler extends CommandHandler
{
    /**
     * Adds the actor to the inbox's members.
     */
    public function handle(Inbox $inbox, Actor $member, InboxAccess $access): Inbox
    {
        $inbox->addMember($member, $access);

        return $inbox;
    }
}
