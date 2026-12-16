<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Shell\Events\ProcessFinished;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Models\DockItem;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the cards of a command that ended closed when it ended well.
 */
final readonly class ExpireEndedProcessDock implements DisplayOnly
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Has the command's cards closed the wait it requests after it ended; nothing for a command with no open card, or
     * one whose cards stay, such as one that failed.
     */
    public function handle(ProcessFinished $finished): void
    {
        $dockable = new DockableProcess($finished->processId);
        $record = $dockable->record();
        $versions = DockItem::query()->openOfRecord($record)->pluck('version', 'id')->all();

        if ($versions === []) {
            return;
        }

        foreach ($dockable->closeDelaySeconds() as $delay) {
            $this->jobs->dispatch(new CloseRecordDockLater($record->toText(), $versions, $delay));
        }
    }
}
