<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Enums\ProcessOutcome;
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
    public const int SECONDS = 5;

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Has the command's cards closed the wait it requests after it ended; nothing for one that failed or has no open
     * card.
     */
    public function handle(ProcessFinished $finished): void
    {
        $record = RecordReference::to(Process::class, $finished->processId);
        $versions = DockItem::query()->openOfRecord($record)->pluck('version', 'id')->all();

        if ($versions === [] || $this->hasFailed($finished->processId)) {
            return;
        }

        $this->jobs->dispatch(new CloseRecordDockLater($record->toText(), $versions, self::SECONDS));
    }

    /**
     * Whether the command ended badly.
     */
    private function hasFailed(string $processId): bool
    {
        $process = Process::query()->withOutputEnd()->findOrFail($processId);

        return ProcessOutcome::of($process->asResource())->is(ProcessOutcome::Failed);
    }
}
