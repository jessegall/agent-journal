<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Decides who may comment on a message: everyone who may write in its chat.
 */
final readonly class MessageAccess
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Refuses a comment on a message the actor may not reply to, or that is not in the chat the comment names.
     */
    public function requireFor(Actor $actor, CreateCommentData $data): void
    {
        foreach ($data->messageId as $messageId) {
            if (! $this->allows($actor, RecordReference::fromText($data->record), $messageId)) {
                throw CommentRefused::messageClosed();
            }
        }
    }

    /**
     * Whether the record is a chat the actor may write in, with the message in it.
     */
    private function allows(Actor $actor, RecordReference $chat, string $messageId): bool
    {
        if (! $chat->isOf(Inbox::class)) {
            return false;
        }

        if ($this->inboxes->findFirst(InboxFilters::writableBy($actor)->only($chat->id))->isEmpty()) {
            return false;
        }

        return $this->inboxes->messageHeaders(MessageFilters::inInbox($chat->id)->only($messageId))->isNotEmpty();
    }
}
