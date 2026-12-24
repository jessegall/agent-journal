<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\UserActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;

/**
 * Whether an actor may change a task, checked on the locked task by every command that changes one: its holder and the
 * agents above the holder may, and so may every user.
 */
final readonly class TaskAccess
{
    public function __construct(
        private UserActorType $users,
        private AgentsApi $agents,
        private ActorNameReader $names,
        private WorkingProjectReader $projects,
    ) {}

    /**
     * Refuses who may not work on the task, with who has it.
     */
    public function assertMayWork(Actor $actor, Task $task): void
    {
        if ($this->users->includes($actor)) {
            return;
        }

        $this->assertAgentThere($actor);

        $holderId = $task->holder_actor_id->getOrThrow(TaskRefused::untaken($task));

        if ($holderId !== $actor->actorId() && ! $this->isAbove($actor, $holderId)) {
            throw TaskRefused::heldByAnother($task->label(), $this->names->nameOf($holderId));
        }
    }

    /**
     * Refuses who may not give the task away or delete it: whoever may not work on it, and a subagent that was given it.
     */
    public function assertMayHandOver(Actor $actor, Task $task): void
    {
        $this->assertMayWork($actor, $task);

        if ($task->isHeldBy($actor) && ! $task->isMadeBy($actor) && $this->isSubagent($actor)) {
            throw TaskRefused::givenToSubagent($task->number);
        }
    }

    /**
     * Refuses an agent a task it may not take: one that is no longer open, that lost who had it, or of a project it does not
     * work in.
     */
    public function assertMayTake(Actor $actor, Task $task): void
    {
        if ($this->users->includes($actor)) {
            return;
        }

        $this->assertAgentThere($actor);

        if ($task->holding->is(TaskHolding::Lost)) {
            throw TaskRefused::untaken($task);
        }

        if ($task->status->isNot(TaskStatus::Open)) {
            throw TaskRefused::notOpen($task->number, $task->status->label());
        }

        if ($task->place->is(TaskPlace::Unknown)) {
            throw TaskRefused::projectUnknown($task->number);
        }

        $this->assertWorksInProjectOf($actor, $task);
    }

    /**
     * Refuses a task of another project than the one the actor works in; a task outside every project is done anywhere.
     */
    public function assertWorksInProjectOf(Actor $actor, Task $task): void
    {
        $workingProjectId = $this->projects->projectOf($actor->actorId());

        if ($task->project_id->isDefined() && ! $task->project_id->isSameAs($workingProjectId)) {
            throw TaskRefused::otherProject($task);
        }
    }

    /**
     * Refuses an actor that is no agent of the journal, such as one that was deleted.
     */
    private function assertAgentThere(Actor $actor): void
    {
        if ($this->agents->findFirst(AgentFilters::forActors($actor->actorId()))->isEmpty()) {
            throw TaskRefused::strangeActor();
        }
    }

    /**
     * Whether the actor started the holder, itself or through a subagent of its own.
     */
    private function isAbove(Actor $actor, string $holderId): bool
    {
        return $this->agents->findMany(AgentFilters::above($holderId))
            ->contains(static fn (AgentContract $agent): bool => $agent->actorId === $actor->actorId());
    }

    /**
     * Whether another agent started it.
     */
    private function isSubagent(Actor $actor): bool
    {
        return $this->agents->findFirst(AgentFilters::above($actor->actorId()))->isDefined();
    }

    /**
     * Refuses everyone but a user.
     */
    public function assertIsUser(Actor $actor): void
    {
        if (! $this->users->includes($actor)) {
            throw TaskRefused::onlyUsers();
        }
    }
}
