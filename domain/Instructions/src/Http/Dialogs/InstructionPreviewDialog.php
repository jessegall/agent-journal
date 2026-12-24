<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Dialogs;

use App\Engine\Domains\Paginated;
use App\Http\Data\InstructionPreviewData;
use App\Http\Dialogs\PreviewDialog;
use App\Http\Instructions\Contracts\InstructionPreviewReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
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

    public function __construct(private AgentsApi $agents, private InstructionPreviewReader $previews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): InstructionPreviewData
    {
        $agents = $this->agents->findMany(AgentFilters::all()->listed(), new Paginated(self::AGENT_LIMIT));

        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();

        return $this->previews
            ->previewAmong($actorIds)
            ->getOrCall(InstructionPreviewData::withoutAgent(...));
    }
}
