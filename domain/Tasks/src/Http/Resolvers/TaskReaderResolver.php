<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\TasksStore;
use Spatie\LaravelData\Optional;

/**
 * The task the address names, as the reader beside the list shows it: its brief, its outcome and its log.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class TaskReaderResolver implements PageResolver
{
    private const string LOG_TITLE = 'Log';

    private const string STATUS_LABEL = 'Status';

    private const string OUTCOME_LABEL = 'Outcome';

    private const string IMPORTANT_NOTE = 'important';

    public function __construct(private TaskRequest $request, private TasksStore $tasks) {}

    /**
     * The task's reader.
     */
    public function resolve(): RecordReaderData
    {
        $task = $this->request->task();
        $lines = $this->tasks->logsOf($task)->map(self::lineOf(...))->all();

        return RecordReaderData::titled("Task {$task->number}")
            ->withSubtitle($task->title)
            ->withField(self::STATUS_LABEL, $task->status->value)
            ->withFieldWhenSet(self::OUTCOME_LABEL, $task->outcome)
            ->withBody($task->brief)
            ->withSection(self::LOG_TITLE, $lines);
    }

    /**
     * One log line, marked when it is important.
     */
    private static function lineOf(TaskLog $log): ReaderLineData
    {
        $note = $log->is_important ? self::IMPORTANT_NOTE : Optional::create();

        return new ReaderLineData($log->text, $note);
    }
}
