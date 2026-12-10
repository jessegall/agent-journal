<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordReaderData;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One task beside the list, with its brief, its outcome and its log. Opening it changes nothing.
 */
final class TaskShowPage extends TasksPageLayout
{
    private const string LOG_TITLE = 'Log';

    private const string IMPORTANT_NOTE = 'important';

    protected function selectedKey(Request $request): string|null
    {
        return $this->taskId($request);
    }

    protected function reader(Request $request): Option
    {
        $task = $this->tasks->findOrFail($this->taskId($request));
        $lines = $this->tasks->logsOf($task)->map(self::lineOf(...))->all();
        $log = ReaderSectionData::from(['title' => self::LOG_TITLE, 'lines' => $lines]);
        $reader = RecordReaderData::from([
            'title' => "Task {$task->number}",
            'subtitle' => $task->title,
            'fields' => $this->fieldsOf($task),
            'body' => $task->brief,
            'sections' => [$log],
        ]);

        return Some::create($reader);
    }

    /**
     * The task's status, and its outcome once it has one.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Task $task): array
    {
        $fields = [ReaderFieldData::from(['label' => 'Status', 'value' => $task->status->value])];

        foreach ($task->outcome as $outcome) {
            $fields[] = ReaderFieldData::from(['label' => 'Outcome', 'value' => $outcome]);
        }

        return $fields;
    }

    /**
     * One log line, marked when it is important.
     */
    private static function lineOf(TaskLog $log): ReaderLineData
    {
        $note = $log->is_important ? self::IMPORTANT_NOTE : Optional::create();

        return ReaderLineData::from(['text' => $log->text, 'note' => $note]);
    }

    /**
     * The id of the task in the address.
     */
    private function taskId(Request $request): string
    {
        return (string) $request->route('task');
    }
}
