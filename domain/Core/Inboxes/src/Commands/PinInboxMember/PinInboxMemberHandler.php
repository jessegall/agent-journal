<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PinInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(PinInboxMemberCommand::class)]
final readonly class PinInboxMemberHandler extends CommandHandler
{
    /**
     * Pins the actor's tab of the inbox.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->pinMember($actor);

        return $inbox;
    }
}
