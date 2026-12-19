<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Handles the reading of some messages of one or more inboxes.
 */
#[Handles(ReadMessagesCommand::class)]
final readonly class ReadMessagesHandler extends CommandHandler
{
    /**
     * Records the actor as a reader of those of the messages it has not read; one that changed since it was shown stays
     * unread.
     *
     * @param  ReadMessagesCommand  $command
     * @param  list<Inbox>  $inboxes
     * @param  Actor  $actor
     * @return list<Inbox>
     */
    public function handle(ReadMessagesCommand $command, array $inboxes, Actor $actor): array
    {
        foreach ($inboxes as $inbox) {
            $inbox->readMessages($actor, $command->versions);
        }

        return $inboxes;
    }
}
