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
final class MainAgentReader
{
    /**
     * @var array<string, list<string>>
     */
    private array $originInboxes = [];

    public function __construct(private readonly DriverRunStore $runs) {}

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
     * The inboxes the line of work of the agent was started in, the one it began in first; none for a main agent.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function originInboxesOf(string $actorId): array
    {
        // A line that goes back to another agent never changes, so one read serves every asker of the request.
        $inboxIds = $this->originInboxes[$actorId] ?? $this->readOriginInboxes($actorId);

        if ($inboxIds !== []) {
            $this->originInboxes[$actorId] = $inboxIds;
        }

        return $inboxIds;
    }

    /**
     * The inbox in which the main agent gave out the work the agent waits for: that of its own run, that of its child
     * agent above the agent, or else that of its newest run.
     *
     * @param  string  $actorId
     * @param  QueuedAgentData  $waiting
     * @return Option<string>
     */
    public function inboxFor(string $actorId, QueuedAgentData $waiting): Option
    {
        if ($waiting->actorId === $actorId) {
            return InboxSubject::inboxIdOf($waiting->subject);
        }

        return $this->branchOf($actorId, $waiting->actorId)
            ->flatMap(static fn (Agent $agent): Option => $agent->origin_subject)
            ->flatMap(InboxSubject::inboxIdOf(...))
            ->orElse($this->newestInboxOf($actorId));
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
     * Reads the inboxes the agents of the line were started in, from the top of the line down to the agent.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function readOriginInboxes(string $actorId): array
    {
        $line = Agent::query()->lineOf($actorId)->get()->keyBy('id');
        $member = $line->firstWhere('actor_id', $actorId);
        $inboxIds = [];

        while ($member !== null) {
            foreach ($member->origin_subject->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
                array_unshift($inboxIds, $inboxId);
            }

            $member = $member->parent_id
                ->flatMap(static fn (string $parentId): Option => Option::fromValue($line->get($parentId)))
                ->getOrElse(null);
        }

        return $inboxIds;
    }

    /**
     * The inbox of the main agent's newest run.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function newestInboxOf(string $actorId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($actorId))
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject));
    }
}
