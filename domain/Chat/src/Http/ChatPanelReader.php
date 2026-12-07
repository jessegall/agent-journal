<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\Sharing\PanelReadProvider;
use App\Projects\Models\Project;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\FoldedChatsInput;
use Domain\Chat\Http\Loaders\AgentProjectsLoader;
use Domain\Chat\Http\Loaders\FoldedChatsLoader;
use Domain\Chat\Http\Loaders\SubagentChatLoader;
use Domain\Chat\Http\Loaders\SubagentsLoader;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Optional reads for Chat's panels.
 */
final readonly class ChatPanelReader implements SharedPageDataProvider
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProvider $reads,
        private Gate $gate,
        private FoldedChatsLoader $foldedChats,
        private SubagentsLoader $agentBranches,
        private SubagentChatLoader $branchChat,
        private AgentProjectsLoader $agentProjects,
    ) {}

    public function props(): array
    {
        if ($this->hasNoActingRequest()) {
            return [];
        }

        $props = [
            'foldedChats' => $this->reads->portion(FoldedChatsInput::class, $this->foldedChats->__invoke(...)),
            'agentBranches' => $this->reads->portion(AgentInput::class, $this->agentBranches->__invoke(...)),
            'branchChat' => $this->reads->portion(AgentInput::class, $this->branchChat->__invoke(...)),
        ];

        if ($this->gate->allows(AccessType::Create->ability(), Project::class)) {
            $props['agentProjects'] = $this->reads->portion(AgentInput::class, $this->agentProjects->__invoke(...));
        }

        return $props;
    }

    private function hasNoActingRequest(): bool
    {
        return ! $this->reads->hasRequest() || ! $this->actors->hasActor();
    }
}
