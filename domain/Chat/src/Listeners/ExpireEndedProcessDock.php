<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Models\DockItem;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the cards of a command closed once it ended; those of one that failed stay until the user saw or closed them.
 */
#[DisplayOnly]
final readonly class ExpireEndedProcessDock
{
    /**
     * The seconds the cards of a command stay after it ended.
     */
    public const int SECONDS = 10;

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Has the command's cards closed a while after it ended, however it ended; nothing for one without an open card.
     */
    public function handle(ProcessFinished $finished): void
    {
        $record = RecordReference::to(Process::class, $finished->processId);
        $versions = DockItem::query()->openOfRecord($record)->pluck('version', 'id')->all();

        if ($versions === []) {
            return;
        }

        $this->jobs->dispatch(new CloseRecordDockLater($record->toText(), $versions, self::SECONDS));
    }
}
