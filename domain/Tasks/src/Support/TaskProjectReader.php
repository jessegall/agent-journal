<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Collection;

/**
 * Loads the projects for a group of tasks in one read.
 */
final readonly class TaskProjectReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The names of one project, if it still exists.
     *
     * @param  string  $id
     * @return Option<ProjectName>
     */
    public function findName(string $id): Option
    {
        $filters = ProjectFilters::all()->only($id);

        return Option::fromValue($this->projects->findMany($filters, new ProjectNames())->get($id));
    }

    /**
     * Supplies each task with its project, including when it has none.
     *
     * @param  Collection<int, Task>  $tasks
     */
    public function load(Collection $tasks): void
    {
        $ids = $tasks->flatMap(static fn (Task $task): array => [...$task->project_id])->unique()->values()->all();
        $filters = ProjectFilters::all()->only($ids);
        $projects = $this->projects->findMany($filters, new ProjectNames());

        foreach ($tasks as $task) {
            $project = Option::fromValue($projects->get($task->project_id->getOrElse('')));

            $task->withProjectName($project);
        }
    }
}
