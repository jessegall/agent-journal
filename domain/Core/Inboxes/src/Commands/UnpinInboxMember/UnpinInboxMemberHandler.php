<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UnpinInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UnpinInboxMemberCommand::class)]
final readonly class UnpinInboxMemberHandler extends CommandHandler
{
    /**
     * Unpins the actor's tab of the inbox.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->unpinMember($actor);

        return $inbox;
    }
}
