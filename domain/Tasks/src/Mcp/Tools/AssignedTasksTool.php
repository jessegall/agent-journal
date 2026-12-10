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
#[Name('tasks_assigned')]
#[Description('The tasks you hold, with their assignment references and current runs.')]
final class AssignedTasksTool extends TaskListTool
{
    public function __construct(NumberedPageReaderContract $pages, private readonly TaskSource $reader)
    {
        parent::__construct($pages);
    }

    protected function tasks(TaskListSelection $filters): TaskList
    {
        return $this->reader->assignedToCaller($filters);
    }
}
