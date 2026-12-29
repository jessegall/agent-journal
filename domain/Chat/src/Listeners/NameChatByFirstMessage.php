<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Options\Some;
use Domain\Chat\Dto\ChatNameReply;
use Domain\Chat\Jobs\NameChat;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Gives a chat that started without a name the first words of its first message, and has it named after that message.
 */
final readonly class NameChatByFirstMessage
{
    public function __construct(
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
    ) {}

    /**
     * Names a chat without a name by its first words and queues a better name; a later message never asks for another one.
     */
    public function handle(MessageCreated $created): void
    {
        if ($created->number !== 1) {
            return;
        }

        foreach ($this->inboxes->findById($created->inboxId)->filter(self::isUnnamed(...)) as $inbox) {
            $this->nameByFirstWords($inbox, $created->messageId);

            $this->queueBetterName($created);
        }
    }

    /**
     * Names the chat by the first words of the message.
     */
    private function nameByFirstWords(InboxContract $inbox, string $messageId): void
    {
        $filters = MessageFilters::inInbox($inbox->id)->only([$messageId])->withQuoteAndFiles();
        $revision = new Some($inbox->labelRevision);

        foreach ($this->inboxes->findMessages($filters) as $message) {
            $this->inboxes->rename($inbox->id, ChatNameReply::ofFirstWords($message)->name, $revision);
        }
    }

    /**
     * Queues the naming by a disposable agent, which keeps a name given after this one.
     */
    private function queueBetterName(MessageCreated $created): void
    {
        foreach ($this->inboxes->findById($created->inboxId) as $inbox) {
            $this->jobs->dispatch(new NameChat($inbox->id, $created->messageId, $inbox->labelRevision));
        }
    }

    /**
     * Whether the chat has no name of its own.
     */
    private static function isUnnamed(InboxContract $inbox): bool
    {
        return $inbox->label === __('chat.unnamed');
    }
}
