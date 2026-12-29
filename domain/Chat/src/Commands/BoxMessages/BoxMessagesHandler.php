<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\BoxMessages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Jobs\ShowBulkReceiver;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Generator;

#[Handles(BoxMessagesCommand::class)]
final readonly class BoxMessagesHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Creates the box with the message as its first, and sends one on a card to the open pages.
     *
     * @param  BoxMessagesCommand  $command
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @return Generator<int, ShowBulkReceiver, mixed, ChatMark>
     */
    public function handle(BoxMessagesCommand $command, Actor $actor, InboxContract $inbox): Generator
    {
        $filters = MessageFilters::inInbox($command->agentsInboxId)->only([$command->messageId]);
        $first = $this->inboxes->findMessages($filters, new MessageHeaders())->sole();

        $box = ChatMark::createMessageBox($actor, $inbox, $first, $command->bulkId);

        if ($box->standsOnCard()) {
            yield new ShowBulkReceiver($box->id);
        }

        return $box;
    }
}
