<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * Finds the one task an agent works on now, and those it has beside it.
 */
final readonly class TaskFocusReader
{
    /**
     * The task in focus: of those the agent started the one changed last, and else the next it can take; none for an
     * agent without either.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Option<Task>
     */
    public function focusOf(Actor $actor, Option $projectId = new None()): Option
    {
        $started = self::tasksOf($actor, TaskStatus::Started, $projectId)->lastChangedFirst(1)->option();

        return $started->orElse(self::tasksOf($actor, TaskStatus::Open, $projectId)->nextFirst()->option());
    }

    /**
     * The tasks of the agent with the status beside the one in focus, the next to do first.
     *
     * @param  Actor  $actor
     * @param  TaskStatus  $status
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Collection<int, covariant Task>
     */
    public function tasksBeside(Actor $actor, TaskStatus $status, Option $projectId = new None()): Collection
    {
        $focusIds = $this->focusOf($actor, $projectId)->map(static fn (Task $task): string => $task->id);

        return self::tasksOf($actor, $status, $projectId)->whereKeyNot([...$focusIds])->nextFirst()->get()->toBase();
    }

    /**
     * The tasks of the agent with the status, in its project or in none.
     *
     * @param  Actor  $actor
     * @param  TaskStatus  $status
     * @param  Option<string>  $projectId
     * @return ModelQuery<Task>
     */
    private static function tasksOf(Actor $actor, TaskStatus $status, Option $projectId = new None()): ModelQuery
    {
        return Task::query()->heldBy($actor->actorId())->notOfOtherProjects($projectId)->withStatuses($status);
    }
}
