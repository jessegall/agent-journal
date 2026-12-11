<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UpdateInboxMemberCommand::class)]
final readonly class UpdateInboxMemberHandler extends CommandHandler
{
    /**
     * Changes the actor's membership of the inbox.
     */
    public function handle(Inbox $inbox, Actor $actor, UpdateInboxMemberData $data): Inbox
    {
        $inbox->updateMember($actor, $data);

        return $inbox;
    }
}
