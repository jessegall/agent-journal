<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\ReadOnce;
use App\Http\Sharing\OccurrenceSelection;
use App\Projects\Models\Project;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Http\Support\AgentList;
use Domain\Chat\Http\Support\AgentProjectsRead;
use Domain\Chat\Http\Support\SubagentChatRead;
use Domain\Chat\Http\Support\SubagentListSource;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Chat's panel occurrences, each under its own key and read only when selected: a folded chat per agent, an agent's
 * branch of subagents, a subagent's conversation and, for a viewer who may create projects, an agent's projects.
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
        private Gate $gate,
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
     * An agent's projects per agent the visit names, for a viewer who may create projects only.
     *
     * @return array<string, mixed>
     */
    private function agentProjectProps(): array
    {
        if (! $this->gate->allows(AccessType::Create->ability(), Project::class)) {
            return [];
        }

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
