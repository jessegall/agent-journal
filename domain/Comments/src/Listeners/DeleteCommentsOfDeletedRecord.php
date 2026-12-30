<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\DeletedRecords;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use Domain\Comments\Commands\DeleteCommentsOfRecord\DeleteCommentsOfRecordCommand;
use Domain\Comments\Models\Comment;

/**
 * Deletes the comments of a deleted record: nobody can find them anymore.
 */
final readonly class DeleteCommentsOfDeletedRecord
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes its comments.
     */
    public function handle(RecordDeletedEvent|RecordsDeletedEvent $event): void
    {
        foreach (array_chunk(DeletedRecords::textsOf($event), QueryLimit::MOST_RECORDS) as $records) {
            foreach (Comment::query()->onRecords($records)->distinct()->textsOf('record') as $record) {
                $this->commands->dispatch(new DeleteCommentsOfRecordCommand($record));
            }
        }
    }
}
