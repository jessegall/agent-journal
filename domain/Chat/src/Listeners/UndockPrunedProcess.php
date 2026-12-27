<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\UndockRecord\UndockRecordCommand;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Models\DockItem;

/**
 * Closes the open cards of a command that is no longer kept, in every chat, also a pinned one: it has nothing to show.
 */
final readonly class UndockPrunedProcess
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes the cards of each pruned command that is still docked.
     */
    public function handle(ProcessesPruned $pruned): void
    {
        $records = array_map(self::referenceOf(...), $pruned->processIds);
        $dockedRecords = DockItem::query()->openOfAny($records)->distinct()->pluck('record');

        foreach ($dockedRecords as $record) {
            $this->commands->dispatch(new UndockRecordCommand($record, UndockItemsData::now()));
        }
    }

    /**
     * The reference a card of the process holds.
     */
    private static function referenceOf(string $processId): RecordReference
    {
        return RecordReference::to(Process::class, $processId);
    }
}
