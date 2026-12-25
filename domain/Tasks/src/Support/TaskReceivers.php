<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Exceptions\TaskRefused;

/**
 * Finds who a task is given to and says whether it can get one: a user, a main agent, or a subagent whose work still
 * stands.
 */
final readonly class TaskReceivers
{
    /**
     * The name that leaves a task to whoever starts it.
     */
    public const string ANYONE = 'anyone';

    public function __construct(
        private RecordTypeRegistry $types,
        private ActorResolver $actors,
        private UserActorType $users,
        private AgentsApi $agents,
        private ClosedWorkActorIds $closedWork,
        private WorkerAccess $workers,
    ) {}

    /**
     * The actor of the name, such as agent:17 or the id of an agent or a user; none for anyone.
     *
     * @param  string  $name
     * @return Option<Actor>
     */
    public function named(string $name): Option
    {
        if ($name === self::ANYONE) {
            return new None();
        }

        $actor = $this->actors->findActor($this->types->actorIdOf($name))->getOrThrow(TaskRefused::receiverGone());

        return new Some($actor);
    }

    /**
     * Refuses an actor that cannot do the task, an agent of another user, and to an agent a subagent of another agent;
     * anyone may keep a task itself.
     */
    public function assertMayGet(Actor $receiver, Actor $giver): void
    {
        if ($receiver->actorId() === $giver->actorId() || $this->users->includes($receiver)) {
            return;
        }

        if (! $this->workers->isOpenTo($giver, $receiver->actorId())) {
            throw TaskRefused::receiverGone();
        }

        $agent = $this->agents->findFirst(AgentFilters::forActors($receiver->actorId()))
            ->getOrThrow(TaskRefused::receiverGone());

        foreach ($this->agents->findMany(AgentFilters::parentOf($agent->actorId)) as $parent) {
            $this->assertSubagentMayGet($agent, $parent, $giver);
        }
    }

    /**
     * Refuses a subagent whose work is over, and one of another agent than the giver.
     */
    private function assertSubagentMayGet(AgentContract $subagent, AgentContract $parent, Actor $giver): void
    {
        if ($this->agents->findMany(AgentFilters::all()->only($subagent->id), $this->closedWork) !== []) {
            throw TaskRefused::receiverDone($subagent->name);
        }

        if (! $this->users->includes($giver) && ! $this->isFamily($subagent->actorId, $giver->actorId())) {
            throw TaskRefused::strangeSubagent($subagent->name, $parent->name);
        }
    }

    /**
     * Whether one of the two agents started the other, itself or through a subagent of its own.
     */
    private function isFamily(string $firstActorId, string $secondActorId): bool
    {
        return $this->isAbove($firstActorId, $secondActorId) || $this->isAbove($secondActorId, $firstActorId);
    }

    /**
     * Whether the second agent is above the first.
     */
    private function isAbove(string $actorId, string $aboveActorId): bool
    {
        return $this->agents->findMany(AgentFilters::above($actorId))
            ->contains(static fn (AgentContract $agent): bool => $agent->actorId === $aboveActorId);
    }
}
