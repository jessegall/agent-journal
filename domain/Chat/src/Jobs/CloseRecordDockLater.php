<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\UndockItemsData;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Closes the cards of a record that are not pinned, once the wait the record asks for is over.
 */
final readonly class CloseRecordDockLater implements BusMessage, DisplayOnly, ShouldQueue
{
    /**
     * @param  string  $record
     * @param  array<string, int>  $versions  the version of each open card when the close was asked
     * @param  int  $delay
     */
    public function __construct(public string $record, public array $versions, public int $delay) {}

    /**
     * Closes the record's cards that are not pinned.
     */
    public function handle(CommandBus $commands): void
    {
        $data = UndockItemsData::from(['versions' => $this->versions]);

        $commands->dispatch(new UndockItemsCommand($this->record, $data));
    }
}
