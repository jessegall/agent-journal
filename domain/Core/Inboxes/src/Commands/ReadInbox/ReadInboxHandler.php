<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(ReadInboxCommand::class)]
final readonly class ReadInboxHandler extends CommandHandler
{
    /**
     * Records the actor as a reader of every message of the inbox, and that it opened the inbox now.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->read($actor);

        return $inbox;
    }
}
