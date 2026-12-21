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
 * Has the cards of a command that ended closed when it ended well.
 */
#[DisplayOnly]
final readonly class ExpireEndedProcessDock
{
    /**
     * The seconds the cards of a command stay after it ended well.
     */
    public const int SECONDS = 5;

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Has the command's cards closed the wait it requests after it ended; nothing for a command with no open card, or
     * one whose cards stay, such as one that failed.
     */
    public function handle(ProcessFinished $finished): void
    {
        $process = Process::query()->whereKey($finished->processId)->option();
        $record = RecordReference::to(Process::class, $finished->processId);
        $versions = DockItem::query()->openOfRecord($record)->pluck('version', 'id')->all();

        if ($versions === [] || $process->filter(self::isEndedWell(...))->isEmpty()) {
            return;
        }

        $this->jobs->dispatch(new CloseRecordDockLater($record->toText(), $versions, self::SECONDS));
    }

    /**
     * Whether the command ended well.
     */
    private static function isEndedWell(Process $process): bool
    {
        return $process->hasSucceeded();
    }
}
