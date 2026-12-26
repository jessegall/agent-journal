<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\ActorIds;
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
 * agents above the holder may, and so may every user. Its maker and the agents above it change a task nobody has.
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

        if ($task->isForAnyone() && $this->isMakerOrAbove($actor, $task)) {
            return;
        }

        $holderId = $task->holder_actor_id->getOrThrow(TaskRefused::untaken($task));

        if ($holderId !== $actor->actorId() && ! $this->isAbove($actor, $holderId)) {
            throw TaskRefused::heldByAnother($task->label(), $this->names->nameOf($holderId));
        }
    }

    /**
     * Refuses who may not give the task away or delete it: whoever may not work on it, and an agent that has it from an
     * agent above it.
     */
    public function assertMayHandOver(Actor $actor, Task $task): void
    {
        $this->assertMayWork($actor, $task);

        if ($task->isHeldBy($actor) && $this->isFromAbove($task, $actor)) {
            throw TaskRefused::givenFromAbove($task->number);
        }
    }

    /**
     * Refuses who may not give the task to somebody: one nobody has goes from whoever may take it, any other from
     * whoever may hand it over.
     */
    public function assertMayGive(Actor $actor, Task $task): void
    {
        if ($task->isForAnyone()) {
            $this->assertMayTake($actor, $task);

            return;
        }

        $this->assertMayHandOver($actor, $task);
    }

    /**
     * Refuses an agent a task it may not take: one that is no longer open, that lost who had it, or of a project it does
     * not work in.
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
        if (! $this->agents->exists(AgentFilters::forActors($actor->actorId()))) {
            throw TaskRefused::strangeActor();
        }
    }

    /**
     * Whether the actor made the task, or started the agent that did.
     */
    private function isMakerOrAbove(Actor $actor, Task $task): bool
    {
        return $task->isMadeBy($actor) || $this->isAbove($actor, $task->actor_id);
    }

    /**
     * Whether the actor started the holder, itself or through a child agent of its own.
     */
    private function isAbove(Actor $actor, string $holderId): bool
    {
        return $this->agents->findMany(AgentFilters::above($holderId))
            ->contains(static fn (AgentContract $agent): bool => $agent->actorId === $actor->actorId());
    }

    /**
     * Whether an agent above the actor made the task or gave it.
     */
    private function isFromAbove(Task $task, Actor $actor): bool
    {
        $aboveIds = $this->agents->findMany(AgentFilters::above($actor->actorId()), new ActorIds());

        return array_intersect([$task->actor_id, ...$task->giver_actor_id], $aboveIds) !== [];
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
