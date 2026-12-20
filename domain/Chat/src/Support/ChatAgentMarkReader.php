<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Enums\ChatAgentStatus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Support\Collection;

/**
 * Reads the agents of many chats at once, as their tabs and list items show them.
 */
final readonly class ChatAgentMarkReader
{
    public function __construct(
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private PresenceReader $presence,
        private DriverRunStore $runs,
    ) {}

    /**
     * The agent of each chat by the id of its inbox, read with its members; a chat without an agent is left out.
     *
     * @param  Collection<array-key, InboxContract>  $inboxes
     * @return array<string, ChatAgentMarkData>
     */
    public function marksOf(Collection $inboxes): array
    {
        $agents = $this->agentsOf($inboxes);
        $statuses = $this->statusesOf($agents);

        return $agents
            ->map(fn (AgentContract $agent, string $id): ChatAgentMarkData => $this->markOf($agent, $statuses[$id]))
            ->all();
    }

    /**
     * What each agent does in its chat, by the id of its inbox.
     *
     * @param  Collection<string, AgentContract>  $agents
     * @return array<string, ChatAgentStatus>
     */
    private function statusesOf(Collection $agents): array
    {
        $subjects = array_map(InboxSubject::of(...), $agents->keys()->values()->all());
        $actorIds = $agents->pluck('actorId')->unique()->values()->all();

        $workingSubjects = $this->runs->workingSubjectsOf($subjects);
        $onlineActorIds = $this->presence->onlineAmong($actorIds);
        $statuses = [];

        foreach ($agents as $inboxId => $agent) {
            $isWorking = in_array(InboxSubject::of($inboxId), $workingSubjects, true);
            $isHere = self::isHere($agent, $onlineActorIds);

            $statuses[$inboxId] = self::statusOf($isWorking, $isHere);
        }

        return $statuses;
    }

    /**
     * The first agent among the members of each chat, by the id of its inbox.
     *
     * @param  Collection<array-key, InboxContract>  $inboxes
     * @return Collection<string, AgentContract>
     */
    private function agentsOf(Collection $inboxes): Collection
    {
        $memberIds = $inboxes->flatMap->memberActorIds()->unique()->values()->all();
        $agents = $this->agents->findMany(AgentFilters::forActors($memberIds))->keyBy('actorId');

        return $inboxes
            ->keyBy('id')
            ->map(static fn (InboxContract $inbox): Collection => $agents->only($inbox->memberActorIds()))
            ->filter->isNotEmpty()
            ->map->firstOrFail();
    }

    /**
     * Whether the agent can work at once: in a container of the journal, or online elsewhere.
     *
     * @param  AgentContract  $agent
     * @param  list<string>  $onlineActorIds
     * @return bool
     */
    private static function isHere(AgentContract $agent, array $onlineActorIds): bool
    {
        return $agent->driver::worksInAgentContainer() || in_array($agent->actorId, $onlineActorIds, true);
    }

    /**
     * The agent with its state, and the line that says its state, its driver and its model.
     */
    private function markOf(AgentContract $agent, ChatAgentStatus $status): ChatAgentMarkData
    {
        $mark = $this->drivers->markOf($agent->driver);

        $line = __('chat.agent_mark.line', [
            'state' => $status->label(),
            'driver' => $mark->label,
            'model' => $agent->model->label(),
        ]);

        return ChatAgentMarkData::from([
            'mark' => $mark,
            'status' => $status,
            'line' => $line,
        ]);
    }

    /**
     * The state of an agent that works in the chat or not, and is here: in a container of the journal, or online elsewhere.
     */
    private static function statusOf(bool $isWorking, bool $isHere): ChatAgentStatus
    {
        return match (true) {
            $isWorking => ChatAgentStatus::Working,
            $isHere => ChatAgentStatus::Idle,
            default => ChatAgentStatus::Offline,
        };
    }
}
