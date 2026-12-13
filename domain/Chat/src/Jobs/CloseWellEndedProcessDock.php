<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CloseUnpinnedDockItems\CloseUnpinnedDockItemsCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Closes the cards of a command that ended well, five seconds after it ended, unless they are pinned.
 */
final readonly class CloseWellEndedProcessDock implements BusMessage, ShouldQueue
{
    public function __construct(public string $record, public int $delay = DockLongProcess::SECONDS) {}

    /**
     * Closes the record's cards that are not pinned.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new CloseUnpinnedDockItemsCommand($this->record));
    }
}
