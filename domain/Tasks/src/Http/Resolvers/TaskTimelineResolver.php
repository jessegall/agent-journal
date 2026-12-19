<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonInterface;
use Domain\Tasks\Data\TimelineData;
use Domain\Tasks\Data\TimelineDayData;
use Domain\Tasks\Data\TimelineEntryData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Builds the task's log as a timeline: its lines grouped by day, newest first, each with its time and writer.
 *
 * @implements PageResolver<TimelineData>
 */
final readonly class TaskTimelineResolver implements PageResolver
{
    /**
     * The time format.
     */
    private const string TIME_FORMAT = 'HH:mm';

    public function __construct(private TaskRequest $request, private ActorNameReader $names) {}

    /**
     * The task's log grouped by the day each line was written.
     */
    #[Override]
    public function resolve(): TimelineData
    {
        $task = $this->request->record();
        $view = $this->request->logView();
        $logs = $task->getLogsShownIn($view);

        return TimelineData::from([
            'title' => __('tasks.reader_log'),
            'days' => $this->daysOf($logs),
            'count' => $task->countLogs(),
            'isImportantOnly' => $view->isImportantOnly,
            'nextLineCount' => $view->nextLineCount($logs->count()),
            'moreLabel' => __('tasks.reader.more_log'),
            'importantLabel' => __('tasks.reader.important'),
            'importantOnlyLabel' => __('tasks.reader.important_only'),
            'emptyText' => __('tasks.reader.empty_log'),
        ]);
    }

    /**
     * The log lines grouped by the day they were written, each with its time and the name of who wrote it.
     *
     * @param  Collection<int, TaskLog>  $logs
     * @return list<TimelineDayData>
     */
    private function daysOf(Collection $logs): array
    {
        $actorIds = $logs->pluck('actor_id')->unique()->values()->all();
        $names = $this->names->namesOf($actorIds);
        $days = [];

        foreach ($logs->groupBy(self::dayOf(...)) as $day => $dayLogs) {
            $days[] = self::dayDataOf($day, $dayLogs, $names);
        }

        return $days;
    }

    /**
     * One day of the log under its name, each line with its time and writer.
     *
     * @param  string  $day
     * @param  Collection<int, TaskLog>  $dayLogs
     * @param  array<string, string>  $names
     * @return TimelineDayData
     */
    private static function dayDataOf(string $day, Collection $dayLogs, array $names): TimelineDayData
    {
        $entries = [];

        foreach ($dayLogs as $log) {
            $entries[] = self::entryOf($log, $names);
        }

        return TimelineDayData::from([
            'label' => $day,
            'entries' => $entries,
        ]);
    }

    /**
     * The name of the day the line was written: Today, Yesterday or its date.
     */
    private static function dayOf(TaskLog $log): string
    {
        $written = $log->created_at ?? now();

        return match (true) {
            $written->isToday() => __('tasks.reader.today'),
            $written->isYesterday() => __('tasks.reader.yesterday'),
            default => $written->isoFormat(__('tasks.timeline.day_format')),
        };
    }

    /**
     * The time of day, such as 14:32.
     */
    private static function timeOf(CarbonInterface $written): string
    {
        return $written->isoFormat(self::TIME_FORMAT);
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
        return TimelineEntryData::from([
            'time' => Option::fromValue($log->created_at)->map(self::timeOf(...)),
            'writer' => $names[$log->actor_id] ?? $log->actor_id,
            'text' => $log->text,
            'isImportant' => $log->is_important,
        ]);
    }
}
