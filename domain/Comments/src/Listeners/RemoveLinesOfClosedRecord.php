<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\QueryLimit;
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

        $this->chats->removeDeletedRecordMarks([$record]);

        $comments = Comment::query()->onRecord($record->toText())->select('id')->inPartsById();

        foreach ($comments->chunk(QueryLimit::MOST_RECORDS) as $part) {
            $references = iterator_to_array($part->map(self::referenceOf(...)), false);

            $this->chats->removeDeletedRecordMarks($references);
        }
    }

    /**
     * The reference of the comment.
     */
    private static function referenceOf(Comment $comment): RecordReference
    {
        return RecordReference::to(Comment::class, $comment->id);
    }
}
