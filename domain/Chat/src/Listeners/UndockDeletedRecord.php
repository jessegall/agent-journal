<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordDeletedEvent;
use Domain\Chat\Commands\UndockRecord\UndockRecordCommand;
use Domain\Chat\Data\UndockItemsData;

/**
 * Closes the open cards of a deleted record in every chat, also a pinned one: it has nothing to show.
 */
#[DisplayOnly]
final readonly class UndockDeletedRecord
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes its cards.
     */
    public function handle(RecordDeletedEvent $event): void
    {
        $record = $event->deletedRecord();

        $this->commands->dispatch(new UndockRecordCommand($record->toText(), UndockItemsData::now()));
    }
}
