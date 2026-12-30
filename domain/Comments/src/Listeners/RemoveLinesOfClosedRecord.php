<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\DeletedRecords;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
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
    public function handle(RecordDeletedEvent|RecordsDeletedEvent $event): void
    {
        $closedTypes = $this->types->viewerOnlyTypes();

        $closed = array_values(array_filter(
            DeletedRecords::of($event),
            static fn (RecordReference $record): bool => in_array($record->type, $closedTypes, true),
        ));

        foreach (array_chunk($closed, QueryLimit::RECORD_LIMIT) as $records) {
            $texts = array_map(static fn (RecordReference $record): string => $record->toText(), $records);
            $commentIds = Comment::query()->onRecords($texts)->textsOf('id');
            $references = array_map(RecordReference::to(Comment::class, ?), $commentIds);

            foreach (array_chunk([...$records, ...$references], QueryLimit::RECORD_LIMIT) as $gone) {
                $this->chats->removeDeletedRecordMarks($gone);
            }
        }
    }
}
