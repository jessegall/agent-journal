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
     * Records the actor as a reader of the messages it was shown, and that it opened the inbox now.
     */
    public function handle(ReadInboxCommand $command, Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->read($actor, $inbox->getMessages($command->messageIds));

        return $inbox;
    }
}
