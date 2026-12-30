<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\DeletedRecords;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use Domain\Chat\Commands\UndockRecord\UndockRecordCommand;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Models\DockItem;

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
    public function handle(RecordDeletedEvent|RecordsDeletedEvent $event): void
    {
        foreach (array_chunk(DeletedRecords::of($event), QueryLimit::RECORD_LIMIT) as $records) {
            foreach (DockItem::query()->openOfAny($records)->distinct()->textsOf('record') as $record) {
                $this->commands->dispatch(new UndockRecordCommand($record, UndockItemsData::now()));
            }
        }
    }
}
