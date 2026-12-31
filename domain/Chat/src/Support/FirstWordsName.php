<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Some;
use Domain\Chat\Dto\ChatNameReply;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Gives a chat the first words of a message as its name, unless it got a name since.
 */
final readonly class FirstWordsName
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Names the chat whose name has that revision; a message that is gone names nothing.
     */
    public function give(string $inboxId, string $messageId, int $labelRevision): void
    {
        $filters = MessageFilters::inInbox($inboxId)->only([$messageId])->withQuoteAndFiles();
        $revision = new Some($labelRevision);

        foreach ($this->inboxes->findMessages($filters) as $message) {
            $this->inboxes->rename($inboxId, ChatNameReply::ofFirstWords($message)->name, $revision);
        }
    }
}
