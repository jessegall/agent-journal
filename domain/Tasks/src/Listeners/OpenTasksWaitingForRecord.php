<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\DeletedRecords;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Models\Task;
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
                foreach (self::awaitedAmong([$record]) as $awaited) {
                    $this->meet($awaited, $this->lineOf($awaited));
                }
            }

            return;
        }

        foreach (self::awaitedAmong(DeletedRecords::of($event)) as $record) {
            $this->meet($record, __('tasks.waits.deleted'));
        }
    }

    /**
     * Those of the records a task waits for; read together with the tasks.
     *
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    private static function awaitedAmong(array $records): array
    {
        $awaited = [];

        foreach (new Collection($records)->groupBy('type') as $type => $ofType) {
            foreach ($ofType->pluck('id')->chunk(QueryLimit::RECORD_LIMIT) as $ids) {
                $tasks = Task::query()->awaiting($type, ...$ids->values())->with('waits')->inPartsById();

                foreach ($tasks as $task) {
                    $waits = $task->unmetWaits()->where('type', $type)->whereIn('subject_id', $ids);

                    foreach ($waits->pluck('subject_id') as $id) {
                        $awaited[$id] = new RecordReference($type, $id);
                    }
                }
            }
        }

        return array_values($awaited);
    }

    /**
     * Meets the waits on the record.
     */
    private function meet(RecordReference $record, string $line): void
    {
        $this->commands->dispatch(new MeetTaskWaitsCommand($record->type, $record->id, $line));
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
