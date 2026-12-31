<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides who may comment on a record: who may see it, and on a message who may write in its chat.
 */
#[Scoped]
final readonly class CommentAccess
{
    public function __construct(
        private InboxesApi $inboxes,
        private HiddenRecordReader $hidden,
        private RecordTypeRegistry $recordTypes,
    ) {}

    /**
     * Refuses a comment on a record the actor may not see, on a message the actor may not reply to, or on one that is
     * not in the chat the comment names.
     */
    public function assertFor(Actor $actor, CreateCommentData $data): void
    {
        $this->assertVisible($actor, $data->record);

        foreach ($data->messageId as $messageId) {
            if (! $this->allows($actor, RecordReference::fromText($data->record), $messageId)) {
                throw CommentRefused::messageClosed();
            }
        }
    }

    /**
     * Whether the record is a chat the actor may write in, as a reply to a comment on one of its messages needs.
     */
    public function mayWriteIn(Actor $actor, string $record): bool
    {
        $chat = RecordReference::fromText($record);

        return $this->inboxes->exists(InboxFilters::writableBy($actor)->only($chat->id));
    }

    /**
     * Refuses a record that does not exist, and a private one the actor may not see.
     */
    public function assertVisible(Actor $actor, string $record): void
    {
        $reference = RecordReference::fromText($record);

        if ($this->hidden->isHidden($actor, $reference) || $this->recordTypes->findShownRecord($reference)->isEmpty()) {
            throw CommentRefused::recordClosed();
        }
    }

    /**
     * Whether the record is a chat the actor may write in, with the message in it.
     */
    private function allows(Actor $actor, RecordReference $chat, string $messageId): bool
    {
        if (
            ! $chat->isOf(Inbox::class)
            || ! $this->inboxes->exists(InboxFilters::writableBy($actor)->only($chat->id))
        ) {
            return false;
        }

        return $this->inboxes->messageExists(MessageFilters::inInbox($chat->id)->only($messageId));
    }
}
