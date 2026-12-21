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
 * Offers a record to the dock of a chat.
 */
#[DisplayOnly]
final readonly class DockRecordWhenReady implements BusMessage, ShouldQueue
{
    public function __construct(public string $inboxId, public Dockable $dockable) {}

    /**
     * Offers the record.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new DockRecordCommand($this->inboxId, $this->dockable));
    }
}
