<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Mcp;

use App\Mcp\Contracts\OverviewContribution;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\OverviewSection;
use App\Support\NumberedPaging;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Data\TaskFilters;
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
        $states = array_values(
            array_filter(TaskStatus::cases(), fn (TaskStatus $status) => ! $status->hasEnded()),
        );

        $held = $this->tasks->assignedToCaller(new TaskFilters(states: $states, page: new NumberedPaging(1, 1)))->total;
        $stateNames = array_map(fn (TaskStatus $status) => $status->value, $states);

        return OverviewSection::from([
            'title' => 'Tasks you hold',
            'counts' => ['held' => $held],
            'nextAction' => new NextAction('tasks_assigned', ['states' => $stateNames]),
        ]);
    }
}
