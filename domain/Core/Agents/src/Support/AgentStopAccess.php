<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Policies\AgentPolicy;
use Illuminate\Support\Collection;

/**
 * Who may stop what an agent works on, the same for the Stop button and for a call of another domain.
 */
final readonly class AgentStopAccess
{
    public function __construct(private AgentPolicy $policy, private JournalOwners $owners) {}

    /**
     * Whether the actor may stop the run: it takes part in the run's chat, or may change the agent that runs it.
     */
    public function allowsRun(Actor $actor, DriverRunContract $run): bool
    {
        return InboxSubject::inboxIdOf($run->subject)
            ->map($this->policy->takesPart($actor, ?))
            ->getOrCall(fn (): bool => $this->allowsActor($actor, $run->actorId));
    }

    /**
     * Whether the actor is the one named or may change the agent it is; what an agent that is gone left is for the
     * owners.
     */
    public function allowsActor(Actor $actor, string $actorId): bool
    {
        if ($actorId === $actor->actorId()) {
            return true;
        }

        $agents = Agent::query()->forActorIds([$actorId])->get();

        if ($agents->isEmpty()) {
            return $this->owners->includes($actor);
        }

        return $agents->every($this->policy->dismiss($actor, ?));
    }

    /**
     * Refuses unless the actor may stop each of the open runs, or, without one, may stop the agent's work.
     *
     * @param  Actor  $actor
     * @param  string  $agentActorId
     * @param  Collection<string, covariant DriverRunContract>  $open
     */
    public function requireStop(Actor $actor, string $agentActorId, Collection $open): void
    {
        $mayStop = $open->isEmpty()
            ? $this->allowsActor($actor, $agentActorId)
            : $open->every($this->allowsRun($actor, ?));

        if (! $mayStop) {
            throw AgentRefused::cannotStop();
        }
    }
}
