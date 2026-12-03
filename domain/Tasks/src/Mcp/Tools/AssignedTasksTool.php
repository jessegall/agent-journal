<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Enums\DiscoveryProfile;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Dtos\TaskList;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('tasks_assigned')]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[Description('The tasks you hold, with their assignment references and current runs.')]
final class AssignedTasksTool extends TaskListTool
{
    public function __construct(NumberedPageReaderContract $pages, private readonly TaskRepository $reader)
    {
        parent::__construct($pages);
    }

    protected function tasks(TaskFilters $filters): TaskList
    {
        return $this->reader->assignedToCaller($filters);
    }
}
