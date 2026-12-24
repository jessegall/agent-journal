<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Tasks\Data\TimelineData;
use Domain\Tasks\Data\TimelineEntryData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Builds the task's log as a timeline: its lines grouped by day, newest first, each with its time and writer.
 *
 * @implements PageResolver<TimelineData>
 */
final readonly class TaskTimelineResolver implements PageResolver, PlacedResolver
{
    public function __construct(private TaskRequest $request, private ActorNameReader $names) {}

    /**
     * The task's log.
     */
    #[Override]
    public function resolve(): TimelineData
    {
        $task = $this->request->record();
        $view = $this->request->logView();
        $logs = $task->getLogsShownIn($view);

        return TimelineData::builder()
            ->title(__('tasks.reader_log'))
            ->entries($this->entriesOf($logs))
            ->count($task->countLogs())
            ->hasImportant($task->hasImportantLogs())
            ->isImportantOnly($view->isImportantOnly)
            ->nextLineCount($view->nextLineCount($logs->count()))
            ->moreLabel(__('tasks.reader.more_log'))
            ->importantLabel(__('tasks.reader.important'))
            ->importantOnlyLabel(__('tasks.reader.important_only'))
            ->emptyText(__('tasks.reader.empty_log'))
            ->build();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Task::class, $this->request->recordId());
    }

    /**
     * The log lines in their order, each with its time and the name of who wrote it.
     *
     * @param  Collection<int, TaskLog>  $logs
     * @return list<TimelineEntryData>
     */
    private function entriesOf(Collection $logs): array
    {
        $names = $this->names->namesOfOwners($logs);

        return $logs->map(self::entryOf(?, $names))->values()->all();
    }

    /**
     * The line with its time and the name of who wrote it.
     *
     * @param  TaskLog  $log
     * @param  array<string, string>  $names
     * @return TimelineEntryData
     */
    private static function entryOf(TaskLog $log, array $names): TimelineEntryData
    {
        return TimelineEntryData::of(
            $log->id,
            $log->created_at,
            $names[$log->actor_id],
            $log->text,
            $log->is_important,
        );
    }
}
