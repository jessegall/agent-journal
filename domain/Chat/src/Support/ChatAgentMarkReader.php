<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\RunSubjects;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Enums\ChatAgentStatus;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the agents of many chats at once, as their tabs and list items show them.
 */
#[Scoped]
final readonly class ChatAgentMarkReader
{
    public function __construct(
        private KnownAgents $agents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
        private PresenceReader $presence,
    ) {}

    /**
     * The agent of each chat by the id of its inbox, read with its members; a chat without an agent is left out.
     *
     * @param  Collection<covariant array-key, covariant InboxContract>  $inboxes
     * @return array<string, ChatAgentMarkData>
     */
    public function marksOf(Collection $inboxes): array
    {
        $members = $inboxes->keyBy('id')->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds());

        return $this->marksFor($members);
    }

    /**
     * The agent marks of chats whose member ids were already read.
     *
     * @param  Collection<string, list<string>>  $members
     * @return array<string, ChatAgentMarkData>
     */
    public function marksFor(Collection $members): array
    {
        $agents = $this->agentsOf($members);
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

        $filters = DriverRunFilters::bySubjects($subjects);
        $workingSubjects = $this->runs->findMany($filters->working(), new RunSubjects());

        $atRest = $agents->reject(static fn (AgentContract $agent, string $inboxId): bool => in_array(
            InboxSubject::of($inboxId),
            $workingSubjects,
            true,
        ));

        [$containers, $terminals] = $atRest->partition(
            static fn (AgentContract $agent): bool => $agent->worksInAgentContainer,
        );

        $connectedSubjects = $this->connectedAmong($terminals);
        $containerActors = $containers->pluck('actorId')->unique()->values()->all();
        $online = array_fill_keys($this->presence->onlineAmong($containerActors), true);
        $statuses = [];

        foreach ($agents as $inboxId => $agent) {
            $subject = InboxSubject::of($inboxId);
            $isWorking = in_array($subject, $workingSubjects, true);
            $isConnected = in_array($subject, $connectedSubjects, true);
            $isHere = self::isHere($agent, $online, $isConnected);

            $statuses[$inboxId] = self::statusOf($isWorking, $isHere);
        }

        return $statuses;
    }

    /**
     * The subjects of the chats whose agent has a terminal open.
     *
     * @param  Collection<string, AgentContract>  $terminals
     * @return list<string>
     */
    private function connectedAmong(Collection $terminals): array
    {
        if ($terminals->isEmpty()) {
            return [];
        }

        $subjects = array_map(InboxSubject::of(...), $terminals->keys()->values()->all());

        return $this->runs->findMany(DriverRunFilters::bySubjects($subjects)->open(), new RunSubjects());
    }

    /**
     * The first agent among the members of each chat, by the id of its inbox.
     *
     * @param  Collection<string, list<string>>  $members
     * @return Collection<string, AgentContract>
     */
    private function agentsOf(Collection $members): Collection
    {
        $memberIds = $members->collapse()->unique()->values()->all();
        $agents = $this->agents->among($memberIds);

        return $members
            ->map(static fn (array $inboxMembers): Collection => $agents->only($inboxMembers))
            ->filter->isNotEmpty()
            ->map->firstOrFail();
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
            'model' => $agent->modelLabel(),
        ]);

        return ChatAgentMarkData::from([
            'actorId' => $agent->actorId,
            'name' => $agent->name,
            'mark' => $mark,
            'status' => $status,
            'line' => $line,
            'followsPresence' => $agent->worksInAgentContainer,
        ]);
    }

    /**
     * Whether the agent is present: online for one in a container, else with its terminal open.
     *
     * @param  AgentContract  $agent
     * @param  array<string, true>  $online  the actors that are online
     * @param  bool  $isConnected
     * @return bool
     */
    private static function isHere(AgentContract $agent, array $online, bool $isConnected): bool
    {
        if ($agent->worksInAgentContainer) {
            return isset($online[$agent->actorId]);
        }

        return $isConnected;
    }

    /**
     * The state of an agent based on its work in the chat and whether it is present.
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
