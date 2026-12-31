<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitSources;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Says which tasks need a user, as one condition on a query of tasks.
 */
final readonly class TaskUserNeeds
{
    public function __construct(
        private TaskWaitSources $sources,
        private Journal $journal,
        private CurrentActor $current,
        private UserReader $users,
    ) {}

    /**
     * The id of the user who looks; none while an agent or nobody does.
     *
     * @return Option<string>
     */
    public function viewerId(): Option
    {
        return $this->current->acting()
            ->map(static fn (Actor $actor): string => $actor->actorId())
            ->filter(fn (string $id): bool => in_array($id, $this->users->ids(), true));
    }

    /**
     * Those of the unmet waits that ask for a user, read together.
     *
     * @param  list<string>  $waitIds
     * @return list<string>
     */
    public function askingAmong(array $waitIds): array
    {
        $asking = TaskWait::queryUnder(Task::query())
            ->whereKey($waitIds)
            ->where('is_met', false)
            ->where($this->keepAsking(...));

        return $asking->textsOf('id');
    }

    /**
     * Keeps the tasks that need a user: blocked with nothing that opens them, or waiting for what a user decides, and
     * those the user who looks has to try or unblock, or was given by another.
     *
     * @param  Builder<Task>  $query
     * @param  Option<string>  $userId  the user who looks
     */
    public function narrow(Builder $query, Option $userId = new None()): void
    {
        $query->where($this->neededFrom(?, $userId));
    }

    /**
     * Gives each of the tasks whether it needs a user, read together.
     *
     * @param  Collection<int, Task>  $tasks
     */
    public function load(Collection $tasks): void
    {
        if ($tasks->isEmpty()) {
            return;
        }

        $needing = Task::query()->whereKey($tasks->modelKeys())->needingUser($this->viewerId())->pluck('id')->flip();

        foreach ($tasks as $task) {
            $task->withUserNeed($needing);
        }
    }

    /**
     * Gives one task whether it needs a user.
     */
    public function loadOne(Task $task): void
    {
        $this->load(new Collection([$task]));
    }

    /**
     * Keeps the blocked tasks that name nothing they wait for, or that wait for what a user decides.
     *
     * @param  Builder<Task>  $query
     */
    private function keepWaitingForAUser(Builder $query): void
    {
        $query->whereDoesntHave('waits', static function (Builder $waits): void {
            $waits->where('is_met', false);
        });

        $query->orWhereHas('waits', function (Builder $waits): void {
            $waits->where('is_met', false)->where($this->keepAsking(...));
        });
    }

    /**
     * Keeps the waits that ask for a user: marked so, or on a record that waits for one.
     *
     * @param  Builder<TaskWait>  $waits
     */
    private function keepAsking(Builder $waits): void
    {
        $waits->where('needs_user', true);

        foreach ($this->sources->all() as $source) {
            foreach ($source->waitingForUser() as $records) {
                $waits->orWhere(static function (Builder $onRecord) use ($source, $records): void {
                    $onRecord->where('type', $source->type())->whereIn('subject_id', $records);
                });
            }
        }
    }

    /**
     * The open tasks of the user that another domain still holds back, so it is not their turn.
     *
     * @param  string  $userId
     * @return list<string>
     */
    private function heldBackFrom(string $userId): array
    {
        $guards = $this->journal->extensions()->implementing(TaskStartGuard::class)->make();

        if ($guards === []) {
            return [];
        }

        $openIds = Task::query()->heldBy($userId)->withStatuses(TaskStatus::Open)
            ->limit(QueryLimit::RECORD_LIMIT)
            ->pluck('id')
            ->values()
            ->all();

        if ($openIds === []) {
            return [];
        }

        $heldIds = [];

        foreach ($guards as $guard) {
            array_push($heldIds, ...$guard->heldIds($openIds));
        }

        return $heldIds;
    }

    /**
     * Narrows the tasks to the blocked ones waiting for a user and those of the user who looks.
     *
     * @param  Builder<Task>  $tasks
     * @param  Option<string>  $userId
     */
    private function neededFrom(Builder $tasks, Option $userId = new None()): void
    {
        $tasks->where($this->blockedOnAUser(...));

        foreach ($userId as $id) {
            $tasks->orWhere(self::heldToCheck(?, $id));

            $heldBack = $this->heldBackFrom($id);

            $tasks->orWhere(self::givenByAnother(?, $id, $heldBack));
        }
    }

    /**
     * Narrows the tasks to blocked ones that wait for a user.
     *
     * @param  Builder<Task>  $blocked
     */
    private function blockedOnAUser(Builder $blocked): void
    {
        $blocked->where('status', TaskStatus::Blocked)->where($this->keepWaitingForAUser(...));
    }

    /**
     * Narrows the tasks to those the user holds that are in testing or blocked.
     *
     * @param  Builder<Task>  $held
     * @param  string  $id
     */
    private static function heldToCheck(Builder $held, string $id): void
    {
        $held->where('holder_actor_id', $id)->whereIn('status', [TaskStatus::Testing, TaskStatus::Blocked]);
    }

    /**
     * Narrows the tasks to open ones another gave the user, but for those held back.
     *
     * @param  Builder<Task>  $turn
     * @param  string  $id
     * @param  mixed  $heldBack
     */
    private static function givenByAnother(Builder $turn, string $id, mixed $heldBack): void
    {
        $turn->where('holder_actor_id', $id)
            ->where('giver_actor_id', '!=', $id)
            ->where('status', TaskStatus::Open)
            ->whereNotIn('id', $heldBack);
    }
}
