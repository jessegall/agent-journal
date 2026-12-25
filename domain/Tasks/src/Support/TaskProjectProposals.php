<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Collection;

/**
 * Proposes the project of tasks nobody chose one for: the project the agent that made a task certainly worked in then.
 */
final readonly class TaskProjectProposals
{
    public function __construct(private WorkingProjectReader $projects, private DriverRunStore $runs) {}

    /**
     * The proposed project of each task that has a certain one.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, string> the id of the project by the id of the task
     */
    public function forTasks(Collection $tasks): array
    {
        if ($tasks->isEmpty()) {
            return [];
        }

        $actorIds = $tasks->toBase()->pluck('actor_id')->unique()->values()->all();
        $filters = DriverRunFilters::byActors($actorIds);
        $openFilters = $filters->openBetween($tasks->min('created_at'), $tasks->max('created_at'));
        $runs = $this->runs->findMany($openFilters)->groupBy('actorId');
        $places = [];
        $proposals = [];

        foreach ($tasks as $task) {
            $projects = [];

            foreach ($runs->get($task->actor_id, []) as $run) {
                if (! self::wasOpenWhenMade($run, $task)) {
                    continue;
                }

                $places[$run->id] ??= $this->projects->projectOfRun($run);

                $projects[] = $places[$run->id];
            }

            foreach (self::theOneOf($projects) as $projectId) {
                $proposals[$task->id] = $projectId;
            }
        }

        return $proposals;
    }

    /**
     * Whether the run was open when the task was made; one that ended was last changed at its end or later.
     */
    private static function wasOpenWhenMade(DriverRunContract $run, Task $task): bool
    {
        return $run->createdAt <= $task->created_at && (! $run->isEnded || $run->updatedAt >= $task->created_at);
    }

    /**
     * The project when every run worked in the same one; none when one of them worked elsewhere or in no known place.
     *
     * @param  list<Option<string>>  $projects
     * @return Option<string>
     */
    private static function theOneOf(array $projects): Option
    {
        $ids = array_unique(array_map(static fn (Option $project): string => $project->getOrElse(''), $projects));

        if (count($ids) === 1 && Option::fromValue($ids[0])->isDefined()) {
            return new Some($ids[0]);
        }

        return new None();
    }
}
