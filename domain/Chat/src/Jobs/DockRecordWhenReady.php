<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Docking\DockTiming;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Offers a record to the dock of a chat once its wait is over, when it is ready by then.
 */
final readonly class DockRecordWhenReady implements BusMessage, DisplayOnly, ShouldQueue
{
    public function __construct(public string $inboxId, public Dockable $dockable, public int $delay) {}

    /**
     * Offers the record when it is ready; nothing for one that is not, such as a command that ended sooner.
     */
    public function handle(CommandBus $commands): void
    {
        if (new DockTiming($this->dockable)->isReady()) {
            $commands->dispatch(new DockRecordCommand($this->inboxId, $this->dockable));
        }
    }
}
