<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateMessageBox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

#[Handles(CreateMessageBoxCommand::class)]
final readonly class CreateMessageBoxHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Creates the box with the message as its first.
     */
    public function handle(CreateMessageBoxCommand $command, Actor $actor, InboxContract $inbox): ChatMark
    {
        $filters = MessageFilters::inInbox($command->agentsInboxId)->only([$command->messageId]);
        $first = $this->inboxes->findMessages($filters, new MessageHeaders())->sole();

        return ChatMark::createMessageBox($actor, $inbox, $first);
    }
}
