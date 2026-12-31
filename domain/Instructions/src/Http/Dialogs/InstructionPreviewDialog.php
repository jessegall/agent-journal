<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Dialogs;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\ActorIds;
use App\Http\Data\InstructionPreviewData;
use App\Http\Dialogs\PreviewDialog;
use App\Http\Instructions\Contracts\InstructionPreviewReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Exactly what an agent reads, with a choice among the newest agents.
 */
final readonly class InstructionPreviewDialog extends PreviewDialog
{
    /**
     * The most agents to choose from.
     */
    private const int AGENT_LIMIT = 100;

    public function __construct(
        private AgentsApi $agents,
        private InstructionPreviewReader $previews,
        private CurrentActor $current,
        private JournalOwners $owners,
        private ActorUserReader $users,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): InstructionPreviewData
    {
        $readable = $this->readableAgents()->limit(self::AGENT_LIMIT);
        $actorIds = $this->agents->findMany($readable, new ActorIds());

        return $this->previews
            ->previewAmong($actorIds)
            ->getOrCall(InstructionPreviewData::withoutAgent(...));
    }

    /**
     * The agents in the lists that the viewer may read: their own, and every one for an owner of the journal.
     */
    private function readableAgents(): AgentFilters
    {
        $viewer = $this->current->actor();
        $filters = AgentFilters::all()->listed()->undismissed();

        if ($this->owners->includes($viewer)) {
            return $filters;
        }

        return $filters->ownedBy($this->users->userIdOf($viewer->actorId()));
    }
}
