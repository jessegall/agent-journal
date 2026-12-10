<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Deprecated\Http\ReadOnce;
use App\Deprecated\Http\Sharing\OccurrenceSelection;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\AgentProjectsRead;
use Domain\Chat\Http\Support\SubagentChatRead;
use Domain\Chat\Http\Support\SubagentListSource;

/**
 * Chat's panel occurrences, each under its own key and read only when selected: a folded chat per agent, an agent's
 * branch of subagents, a subagent's conversation and an agent's projects.
 *
 * @deprecated
 */
final readonly class ChatPanelReader implements SharedPageDataProvider
{
    public const string FOLDED_CHAT = 'foldedChat';

    public const string AGENT_BRANCH = 'agentBranch';

    public const string BRANCH_CHAT = 'branchChat';

    public const string AGENT_PROJECTS = 'agentProjects';

    public function __construct(
        private CurrentActor $actors,
        private OccurrenceSelection $occurrences,
        private AgentList $listing,
        private SubagentListSource $subagents,
        private SubagentChatRead $branchChats,
        private AgentProjectsRead $agentProjects,
    ) {}

    public function props(): array
    {
        if (! $this->actors->hasActor()) {
            return [];
        }

        return $this->occurrenceProps();
    }

    /**
     * @return array<string, mixed>
     */
    private function occurrenceProps(): array
    {
        return [
            ...$this->foldedChatProps(),
            ...$this->occurrences->ofRecords(self::AGENT_BRANCH, 'agentBranches', $this->subagents->of(...)),
            ...$this->occurrences->ofRecords(self::BRANCH_CHAT, 'branchChats', $this->branchChats->of(...)),
            ...$this->agentProjectProps(),
        ];
    }

    /**
     * An agent's projects per agent the visit names.
     *
     * @return array<string, mixed>
     */
    private function agentProjectProps(): array
    {
        return $this->occurrences->ofRecords(self::AGENT_PROJECTS, 'agentProjects', $this->agentProjects->of(...));
    }

    /**
     * One key per folded agent the visit names, all read together once: the agent's chat option, or null when the
     * agent has no running chat the viewer may see.
     *
     * @return array<string, mixed>
     */
    private function foldedChatProps(): array
    {
        $agentIds = $this->occurrences->listedIds('foldedChats');
        $folded = new ReadOnce(fn (): AgentPageData => $this->listing->folded($agentIds));

        return $this->occurrences->ofRecords(
            self::FOLDED_CHAT,
            'foldedChats',
            fn (string $agentId): AgentOptionData|null => $folded()->agentWithId($agentId),
        );
    }
}
