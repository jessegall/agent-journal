<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Comments\Models\Comment;

/**
 * Takes the chat lines of a deleted record only its viewers may see, and of its comments, out of every chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class RemoveLinesOfClosedRecord
{
    public function __construct(private RecordTypeRegistry $types, private ChatApi $chats) {}

    /**
     * Removes the lines; nothing for a record everybody may know of.
     */
    public function handle(RecordDeletedEvent $event): void
    {
        $record = $event->deletedRecord();

        if (! in_array($record->type, $this->types->viewerOnlyTypes(), true)) {
            return;
        }

        $comments = Comment::query()->onRecord($record->toText())->oldestNumberFirst()->get();

        $references = $comments->map(
            static fn (Comment $comment): RecordReference => RecordReference::of($comment),
        );

        $this->chats->removeDeletedRecordMarks([$record, ...$references->values()->all()]);
    }
}
