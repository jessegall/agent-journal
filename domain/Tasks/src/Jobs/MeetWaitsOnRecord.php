<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\Task;

/**
 * Opens what waited for a record that came to its end; one query when nothing did.
 */
final readonly class MeetWaitsOnRecord implements Job
{
    public function __construct(public RecordReference $record, public string $line) {}

    /**
     * Meets the waits on the record, when there are any.
     */
    public function handle(CommandBus $commands): void
    {
        $isAwaited = Task::query()->awaiting($this->record->type, $this->record->id)->exists();

        if ($isAwaited) {
            $commands->dispatch(new MeetTaskWaitsCommand($this->record->type, [$this->record->id], $this->line));
        }
    }
}
