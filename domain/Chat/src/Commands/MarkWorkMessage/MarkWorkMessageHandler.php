<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkWorkMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Jobs\ShowBulkReceiver;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(MarkWorkMessageCommand::class)]
final readonly class MarkWorkMessageHandler extends CommandHandler
{
    /**
     * Creates the mark of the message, and sends one on a card to the open pages.
     *
     * @param  MarkWorkMessageCommand  $command
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @return Generator<int, ShowBulkReceiver, mixed, ChatMark>
     */
    public function handle(MarkWorkMessageCommand $command, Actor $actor, InboxContract $inbox): Generator
    {
        $mark = ChatMark::createChildMark($actor, $inbox, $command->workMessageId, $command->bulkId);

        if ($mark->standsOnCard()) {
            yield new ShowBulkReceiver($mark->id);
        }

        return $mark;
    }
}
