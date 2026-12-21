<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Reads what the agents of an inbox do now: one that works, or a subagent that is done.
 */
final readonly class AgentMessageStateReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ActorResolver $actors,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The state of the agents in the inbox; none when there is nothing to say.
     *
     * @param  string  $inboxId
     * @return Option<AgentMessageStateData>
     */
    public function stateOf(string $inboxId): Option
    {
        $working = $this->runs->workingRunOf(InboxSubject::of($inboxId))->map(
            fn (DriverRun $run): AgentMessageStateData => new AgentMessageStateData(
                $inboxId,
                true,
                __('chat.agent_message.working', ['name' => $this->actors->actorOf($run->actor_id)->name()]),
            ),
        );

        if ($working->isDefined()) {
            return $working;
        }

        return Option::when(
            $this->isFinished($inboxId),
            static fn (): AgentMessageStateData => new AgentMessageStateData($inboxId, false, __('chat.agent_message.finished')),
        );
    }

    /**
     * Whether a subagent of one of the agents gave its result here.
     */
    private function isFinished(string $inboxId): bool
    {
        $agents = $this->agents->findMany(AgentFilters::forActors($this->inboxes->memberActorIds($inboxId)));
        $progress = $this->agents->subagentProgressOf($agents->pluck('id')->values()->all());

        return array_any($progress, static fn (SubagentProgress $one): bool => $one->isFinished());
    }
}
