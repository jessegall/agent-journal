<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Actors\Contracts\CurrentActor;
use App\Domains\Contracts\DomainAvailability;
use App\Http\Pages\AppContext\Contracts\ShellProps;
use App\Http\Sharing\PanelReadProps;
use App\Projects\ConnectionsOwnerCheck;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\FoldedChatsInput;
use Domain\Chat\Http\Loaders\AgentProjectsLoader;
use Domain\Chat\Http\Loaders\FoldedChatsLoader;
use Domain\Chat\Http\Loaders\SubagentChatLoader;
use Domain\Chat\Http\Loaders\SubagentsLoader;

/**
 * Optional reads for Chat's panels.
 */
final readonly class ChatReadProps implements ShellProps
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProps $reads,
        private DomainAvailability $domains,
        private ConnectionsOwnerCheck $owner,
        private FoldedChatsLoader $foldedChats,
        private SubagentsLoader $agentBranches,
        private SubagentChatLoader $branchChat,
        private AgentProjectsLoader $agentProjects,
    ) {}

    public function props(): array
    {
        if (! $this->reads->hasRequest() || ! $this->actors->hasActor() || ! $this->domains->isEnabled('Chat')) {
            return [];
        }

        $props = [
            'foldedChats' => $this->reads->portion(FoldedChatsInput::class, $this->foldedChats->__invoke(...)),
            'agentBranches' => $this->reads->portion(AgentInput::class, $this->agentBranches->__invoke(...)),
            'branchChat' => $this->reads->portion(AgentInput::class, $this->branchChat->__invoke(...)),
        ];

        if ($this->owner->allows($this->actors->actor())) {
            $props['agentProjects'] = $this->reads->portion(AgentInput::class, $this->agentProjects->__invoke(...));
        }

        return $props;
    }
}
