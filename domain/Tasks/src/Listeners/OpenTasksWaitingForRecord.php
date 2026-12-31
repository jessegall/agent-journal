<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Records\DeletedRecords;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitSources;
use Illuminate\Support\Collection;

/**
 * Opens the tasks that waited for a record of any domain that came to its end or is gone.
 */
final readonly class OpenTasksWaitingForRecord
{
    public function __construct(private TaskWaitSources $sources, private CommandBus $commands) {}

    /**
     * Passes on the record; a task's own end is handled where the task changes.
     */
    public function handle(RecordSettledEvent|RecordDeletedEvent|RecordsDeletedEvent $event): void
    {
        if ($event instanceof TaskRecordEvent) {
            return;
        }

        if ($event instanceof RecordSettledEvent) {
            foreach ($event->settledRecord() as $record) {
                foreach (TaskWait::awaitedSubjects($record->type, [$record->id]) as $id) {
                    $this->meet($record->type, [$id], $this->lineOf($record));
                }
            }

            return;
        }

        foreach (new Collection(DeletedRecords::of($event))->groupBy('type') as $type => $records) {
            $ids = TaskWait::awaitedSubjects($type, $records->pluck('id')->values()->all());

            $this->meet($type, $ids, __('tasks.waits.deleted'));
        }
    }

    /**
     * Meets the waits on the records of one type; nothing for none.
     *
     * @param  string  $type
     * @param  list<string>  $ids
     * @param  string  $line
     */
    private function meet(string $type, array $ids, string $line): void
    {
        if ($ids !== []) {
            $this->commands->dispatch(new MeetTaskWaitsCommand($type, $ids, $line));
        }
    }

    /**
     * What the log says about the record.
     */
    private function lineOf(RecordReference $record): string
    {
        foreach ($this->sources->of($record->type) as $source) {
            $targets = $source->targets([$record->id]);

            foreach (Option::fromArraysValue($targets, $record->id) as $target) {
                return $target->overLine;
            }
        }

        return __('tasks.waits.deleted');
    }
}
