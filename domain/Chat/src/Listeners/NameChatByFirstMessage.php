<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\Jobs\NameChat;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has a chat that started without a name named after its first message.
 */
final readonly class NameChatByFirstMessage
{
    public function __construct(
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues the naming for the first message of a chat without a name; a later message never asks for another one.
     */
    public function handle(MessageCreated $created): void
    {
        if ($created->number !== 1) {
            return;
        }

        foreach ($this->inboxes->findById($created->inboxId)->filter(self::isUnnamed(...)) as $inbox) {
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
