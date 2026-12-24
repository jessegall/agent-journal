<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\Enums\ChatAgentStatus;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Projects\Contracts\ProjectAgentSource;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The agents that work in a project in a terminal, each while its terminal is connected.
 */
final readonly class TerminalProjectAgents implements ProjectAgentSource
{
    public function __construct(private AgentsApi $agents, private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentsIn(string $projectId): array
    {
        $chats = TerminalChat::query()->forProject($projectId)->connected()->oldest()->get()->keyBy('agent_actor_id');

        if ($chats->isEmpty()) {
            return [];
        }

        $workingSubjects = $this->runs->workingSubjectsOf($chats->map(self::subjectOf(...))->values()->all());
        $agents = $this->agents->findMany(AgentFilters::forActors($chats->pluck('agent_actor_id')->values()->all()));

        $workingAgentOf = static function (AgentContract $agent) use ($chats, $workingSubjects): WorkingAgent {
            $chat = $chats->firstOrFail('agent_actor_id', $agent->actorId);

            return self::workingAgentOf($chat, $agent, in_array(self::subjectOf($chat), $workingSubjects, true));
        };

        return $agents->map($workingAgentOf)->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [TerminalChatEvent::class, DriverRunShownEvent::class];
    }

    /**
     * The agent of the chat, with whether it works on a turn now and when it started.
     */
    private static function workingAgentOf(TerminalChat $chat, AgentContract $agent, bool $isWorking): WorkingAgent
    {
        if ($isWorking) {
            $state = ReaderStateData::of(ChatAgentStatus::Working->label(), StateTone::Busy);
        } else {
            $state = ReaderStateData::of(ChatAgentStatus::Idle->label(), StateTone::Quiet);
        }

        return new WorkingAgent(
            actorId: $agent->actorId,
            name: $agent->name,
            place: __('terminals.project_agents.place'),
            state: new Some($state),
            startedAt: Option::fromValue($chat->created_at?->toImmutable()),
            badge: new Some(AgentPlaceBadge::of($agent)),
        );
    }

    /**
     * The subject the runs of the chat have.
     */
    private static function subjectOf(TerminalChat $chat): string
    {
        return InboxSubject::of($chat->inbox_id);
    }
}
