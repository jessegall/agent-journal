<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordDeletedEvent;
use Domain\Comments\Commands\DeleteCommentsOfRecord\DeleteCommentsOfRecordCommand;

/**
 * Deletes the comments of a deleted record: nobody can find them anymore.
 */
final readonly class DeleteCommentsOfDeletedRecord
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes its comments.
     */
    public function handle(RecordDeletedEvent $event): void
    {
        $this->commands->dispatch(new DeleteCommentsOfRecordCommand($event->deletedRecord()->toText()));
    }
}
