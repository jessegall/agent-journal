<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Data\QueuedAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the main agent of a chat from any agent that works under it: the one with no agent above it.
 */
#[Scoped]
final readonly class MainAgentReader
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * The actor of the main agent above the actor, or itself when no agent is above it; none when it is no agent.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function mainActorIdOf(string $actorId): Option
    {
        $itself = Agent::query()->forActorId($actorId)->withoutParent()->option();

        return $itself->orElse(Agent::query()->above($actorId)->withoutParent()->option())
            ->map(static fn (Agent $agent): string => $agent->actor_id);
    }

    /**
     * The inbox in which the main agent worked when it started the child agent this line of work goes back to; none for
     * a main agent, whose work goes back to no other.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function originInboxOf(string $actorId): Option
    {
        return $this->mainActorIdOf($actorId)
            ->filterNot(static fn (string $mainId): bool => $mainId === $actorId)
            ->flatMap(fn (string $mainId): Option => $this->branchOf($mainId, $actorId))
            ->flatMap(static fn (Agent $agent): Option => $agent->origin_subject)
            ->flatMap(InboxSubject::inboxIdOf(...));
    }

    /**
     * The inbox in which the main agent gave out the work the agent waits for: that of its own run, that of its child
     * agent above the agent, or else that of its newest run.
     *
     * @param  string  $mainActorId
     * @param  QueuedAgentData  $waiting
     * @return Option<string>
     */
    public function inboxFor(string $mainActorId, QueuedAgentData $waiting): Option
    {
        if ($waiting->actorId === $mainActorId) {
            return InboxSubject::inboxIdOf($waiting->subject);
        }

        return $this->branchOf($mainActorId, $waiting->actorId)
            ->flatMap(static fn (Agent $agent): Option => $agent->origin_subject)
            ->flatMap(InboxSubject::inboxIdOf(...))
            ->orElse($this->newestInboxOf($mainActorId));
    }

    /**
     * The child agent of the main agent that is the actor, or stands above it.
     *
     * @param  string  $mainActorId
     * @param  string  $actorId
     * @return Option<Agent>
     */
    private function branchOf(string $mainActorId, string $actorId): Option
    {
        $main = Agent::query()->forActorId($mainActorId)->firstOrFail();
        $itself = Agent::query()->forActorId($actorId)->startedBy($main->id)->option();

        return $itself->orElse(Agent::query()->above($actorId)->startedBy($main->id)->option());
    }

    /**
     * The inbox of the main agent's newest run.
     *
     * @param  string  $mainActorId
     * @return Option<string>
     */
    private function newestInboxOf(string $mainActorId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($mainActorId))
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject));
    }
}
