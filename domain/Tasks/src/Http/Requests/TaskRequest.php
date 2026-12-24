<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Tasks\Dto\TaskLogView;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one task.
 */
#[Scoped]
class TaskRequest extends RecordRequest
{
    /**
     * The value that holds how many lines of the log the page shows.
     */
    private const string LINES = 'lines';

    /**
     * The value that makes the log show its important lines only.
     */
    private const string IMPORTANT = 'important';

    /**
     * The task the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Task
    {
        return once(fn (): Task => Task::query()->findOrFail($this->recordId()));
    }

    /**
     * The lines of the log the page shows.
     */
    public function logView(): TaskLogView
    {
        $lineCount = $this->integer(self::LINES, TaskLogView::LINES_PER_STEP);

        return new TaskLogView(max($lineCount, 1), $this->boolean(self::IMPORTANT));
    }

    /**
     * The route value that holds the task's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'task';
    }
}
