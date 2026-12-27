<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\MarksRecord;
use Domain\Chat\Dto\RecordLine;
use Domain\Tasks\Marks\CreatedTaskMark;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Writes in the chat of the run that a task was created, with the title of the task, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewTask implements Job
{
    use MarksRecord;

    /**
     * @param  string  $taskId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $taskId, public Option $origin = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return Task::findById($this->taskId)->map(self::lineOf(...));
    }

    /**
     * The line of the task, under its title.
     */
    private static function lineOf(Task $task): RecordLine
    {
        return self::lineAbout(RecordReference::of($task), $task->title, CreateTaskTool::class, CreatedTaskMark::KEY);
    }
}
