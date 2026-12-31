<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\RunActors;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Support\KnownAgents;
use Domain\Chat\Support\KnownMembers;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkProgresses;
use Domain\Core\Agents\InboxSubject;

/**
 * Reads what the agents of an inbox do now: one that works, or a child agent that is done.
 */
final readonly class AgentMessageStateReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ActorNameReader $names,
        private AgentsApi $agents,
        private KnownAgents $knownAgents,
        private WorkProgresses $progress,
        private KnownMembers $members,
    ) {}

    /**
     * What the agent of the inbox is doing: working, or finished with its work; none while it neither works nor is done.
     *
     * @param  string  $inboxId
     * @return Option<AgentMessageStateData>
     */
    public function stateOf(string $inboxId): Option
    {
        return Option::fromValue($this->statesOf([$inboxId])[0] ?? null);
    }

    /**
     * What the agents of the inboxes are doing, read together: those working, and those finished with their work.
     *
     * @param  list<string>  $inboxIds
     * @return list<AgentMessageStateData>
     */
    public function statesOf(array $inboxIds): array
    {
        if ($inboxIds === []) {
            return [];
        }

        $subjects = array_map(InboxSubject::of(...), $inboxIds);

        $filters = DriverRunFilters::bySubjects($subjects)->working();
        $working = $this->runs->findMany($filters, new RunActors())->all();

        $names = $this->names->namesOrGone(array_values($working));
        $states = [];
        $idle = [];

        foreach ($inboxIds as $inboxId) {
            $subject = InboxSubject::of($inboxId);

            if (! array_key_exists($subject, $working)) {
                $idle[] = $inboxId;

                continue;
            }

            $actorId = $working[$subject];

            $states[] = AgentMessageStateData::from([
                'inboxId' => $inboxId,
                'isWorking' => true,
                'label' => __('chat.agent_message.working', ['name' => $names[$actorId]]),
            ]);
        }

        foreach ($this->finishedAmong($idle) as $inboxId) {
            $states[] = AgentMessageStateData::from([
                'inboxId' => $inboxId,
                'label' => __('chat.agent_message.finished'),
            ]);
        }

        return $states;
    }

    /**
     * The inboxes among these where a child agent finished its work, with their agents and progress read once.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    private function finishedAmong(array $inboxIds): array
    {
        $members = $this->members->ofInboxes($inboxIds);
        $actorIds = array_values(array_unique(array_merge(...array_values($members))));

        if ($actorIds === []) {
            return [];
        }

        $agents = $this->knownAgents->among($actorIds);
        $progress = $this->agents->findMany(AgentFilters::forActors($actorIds), $this->progress);

        $finishedActorIds = $agents
            ->filter(
                static fn (AgentContract $agent): bool => isset($progress[$agent->id])
                    && $progress[$agent->id]->isFinished(),
            )
            ->pluck('actorId')
            ->all();

        $finished = array_filter(
            $members,
            static fn (array $memberIds): bool => array_intersect($memberIds, $finishedActorIds) !== [],
        );

        return array_values(array_intersect($inboxIds, array_keys($finished)));
    }
}
