<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CloseUnpinnedDockItems\CloseUnpinnedDockItemsCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Closes the cards of a record that are not pinned, once the wait the record asks for is over.
 */
final readonly class CloseRecordDockLater implements BusMessage, ShouldQueue
{
    public function __construct(public string $record, public int $delay) {}

    /**
     * Closes the record's cards that are not pinned.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new CloseUnpinnedDockItemsCommand($this->record));
    }
}
