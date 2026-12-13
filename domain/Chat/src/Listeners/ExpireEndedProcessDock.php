<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\ExpireProcessDock\ExpireProcessDockCommand;
use Domain\Chat\Models\DockItem;

/**
 * Has the cards of a command that ended taken out of the dock when it ended well.
 */
final readonly class ExpireEndedProcessDock
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the expiry of the command's cards; nothing for a command with no open card.
     */
    public function handle(ProcessFinished $finished): void
    {
        $record = RecordReference::to(Process::class, $finished->processId);
        $isDocked = DockItem::query()->openOfRecord($record)->exists();

        if ($isDocked) {
            $this->commands->dispatch(new ExpireProcessDockCommand($finished->processId));
        }
    }
}
