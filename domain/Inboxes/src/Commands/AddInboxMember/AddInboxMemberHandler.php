<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\AddInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Models\Inbox;

#[Handles(AddInboxMemberCommand::class)]
final readonly class AddInboxMemberHandler extends CommandHandler
{
    public function handle(Inbox $inbox, Actor $member): Inbox
    {
        $inbox->addMember($member);

        return $inbox;
    }
}
