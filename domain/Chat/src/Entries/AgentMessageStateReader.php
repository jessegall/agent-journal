<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\RunActors;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\WorkProgresses;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Reads what the agents of an inbox do now: one that works, or a child agent that is done.
 */
final readonly class AgentMessageStateReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ActorNameReader $names,
        private AgentsApi $agents,
        private WorkProgresses $progress,
        private InboxesApi $inboxes,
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

        $names = $this->names->namesOf(array_values($working));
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
                'label' => __('chat.agent_message.working', ['name' => $names[$actorId] ?? $actorId]),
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
        $members = $this->inboxes->findMany(InboxFilters::all()->withMembers()->only($inboxIds))
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds());

        $actorIds = $members->flatten()->unique()->values()->all();

        if ($actorIds === []) {
            return [];
        }

        $filters = AgentFilters::forActors($actorIds);
        $agents = $this->agents->findMany($filters);
        $progress = $this->agents->findMany($filters, $this->progress);

        $finishedActorIds = $agents
            ->filter(
                static fn (AgentContract $agent): bool => isset($progress[$agent->id])
                    && $progress[$agent->id]->isFinished(),
            )
            ->pluck('actorId')
            ->all();

        return array_values(array_filter(
            $inboxIds,
            static fn (string $inboxId): bool => array_intersect($members->get($inboxId, []), $finishedActorIds) !== [],
        ));
    }
}
