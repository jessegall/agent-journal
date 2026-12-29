<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitSources;

/**
 * Opens the tasks that waited for a record of any domain that came to its end or is gone.
 */
final readonly class OpenTasksWaitingForRecord
{
    public function __construct(private TaskWaitSources $sources, private CommandBus $commands) {}

    /**
     * Passes on the record; a task's own end is handled where the task changes.
     */
    public function handle(RecordSettledEvent|RecordDeletedEvent $event): void
    {
        if ($event instanceof TaskRecordEvent) {
            return;
        }

        if ($event instanceof RecordDeletedEvent) {
            $this->meet($event->deletedRecord(), __('tasks.waits.deleted'));

            return;
        }

        foreach ($event->settledRecord() as $record) {
            $this->meet($record, $this->lineOf($record));
        }
    }

    /**
     * Meets the waits on the record; one indexed query when nothing waits for it.
     */
    private function meet(RecordReference $record, string $line): void
    {
        if (Task::query()->awaiting($record->type, $record->id)->exists()) {
            $this->commands->dispatch(new MeetTaskWaitsCommand($record->type, $record->id, $line));
        }
    }

    /**
     * What the log says about the record.
     */
    private function lineOf(RecordReference $record): string
    {
        foreach ($this->sources->of($record->type) as $source) {
            $targets = $source->targets([$record->id]);

            if (isset($targets[$record->id])) {
                return $targets[$record->id]->overLine;
            }
        }

        return __('tasks.waits.deleted');
    }
}
