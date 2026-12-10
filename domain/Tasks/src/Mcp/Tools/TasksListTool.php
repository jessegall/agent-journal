<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use Domain\Tasks\Contracts\TaskSource;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name('tasks_list')]
#[Description('List visible tasks by title or state, 20 at a time by default.')]
final class TasksListTool extends TaskListTool
{
    public function __construct(NumberedPageReaderContract $pages, private readonly TaskSource $reader)
    {
        parent::__construct($pages);
    }

    protected function tasks(TaskListSelection $filters): TaskList
    {
        return $this->reader->list($filters);
    }
}
