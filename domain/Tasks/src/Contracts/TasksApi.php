<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\TaskFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The tasks as other domains look them up.
 *
 * @extends ResourceApi<TaskContract, TaskFilters>
 */
#[Scoped]
#[Bind(Tasks\TasksApi::class)]
interface TasksApi extends ResourceApi
{
    /**
     * Creates an open task of the actor who works now; refused for a receiver or a project it cannot be given to.
     *
     * @param  string  $title
     * @param  string  $brief
     * @param  string  $holderActorId  who has to do it
     * @param  string  $projectId
     * @return TaskContract
     */
    public function create(string $title, string $brief, string $holderActorId, string $projectId): TaskContract;

    /**
     * Chooses whether the journal starts the open ones of the tasks by itself or leaves that to somebody.
     *
     * @param  list<string>  $taskIds
     * @param  TaskStart  $start
     */
    public function chooseStart(array $taskIds, TaskStart $start): void;

    /**
     * Gives a task to the named actor or to anyone.
     */
    public function assign(string $taskId, string $holderActorId): void;

    /**
     * Changes the words and the priority of a task that are given; the rest stays.
     *
     * @param  string  $taskId
     * @param  Option<string>  $title
     * @param  Option<string>  $brief
     * @param  Option<int>  $priority
     */
    public function change(
        string $taskId,
        Option $title = new None(),
        Option $brief = new None(),
        Option $priority = new None(),
    ): void;

    /**
     * Completes a task, also a blocked one, with what was done as its outcome.
     */
    public function complete(string $taskId, string $outcome): void;

    /**
     * Cancels a task, with the reason as its outcome.
     */
    public function cancel(string $taskId, string $reason): void;

    /**
     * Hands free agents their next tasks, after something of another domain made tasks ready.
     */
    public function handOut(): void;
}
