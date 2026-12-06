<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Mcp;

use App\Mcp\Contracts\OverviewContribution;
use App\Mcp\Data\OverviewSection;
use App\Support\NumberedPage;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Enums\TaskStatus;

/**
 * The tasks section of the caller's overview: how many unfinished tasks it holds, and the call that lists them.
 */
final readonly class HeldTasksOverview implements OverviewContribution
{
    public function __construct(private TaskRepository $tasks) {}

    public function section(): string
    {
        return 'tasks';
    }

    public function read(): OverviewSection
    {
        $states = TaskStatus::unfinished();

        $held = $this->tasks->assignedToCaller(new TaskListSelection(states: $states, page: new NumberedPage(1, 1)))->total;
        $stateNames = array_map(fn (TaskStatus $status) => $status->value, $states);

        return OverviewSection::held('Tasks you hold', $held, 'tasks_assigned', $stateNames);
    }
}
