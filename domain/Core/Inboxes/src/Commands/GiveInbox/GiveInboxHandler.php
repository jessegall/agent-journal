<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\GiveInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(GiveInboxCommand::class)]
final readonly class GiveInboxHandler extends CommandHandler
{
    /**
     * Gives the inbox to the actor.
     */
    public function handle(Inbox $inbox, Actor $newOwner): Inbox
    {
        $inbox->giveTo($newOwner);

        return $inbox;
    }
}
