<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Offers a record to the dock of a chat once its wait is over, when it is ready by then.
 */
#[DisplayOnly]
final readonly class DockRecordWhenReady implements BusMessage, ShouldQueue
{
    public function __construct(public string $inboxId, public Dockable $dockable, public int $delay) {}

    /**
     * Offers the record when it is ready; nothing for one that is not, such as a command that ended sooner.
     */
    public function handle(CommandBus $commands): void
    {
        if ($this->dockable->dockDelaySeconds() === 0) {
            $commands->dispatch(new DockRecordCommand($this->inboxId, $this->dockable));
        }
    }
}
