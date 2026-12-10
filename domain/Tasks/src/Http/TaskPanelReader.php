<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\Sharing\OccurrenceSelection;
use Domain\Tasks\Http\Support\AgentTasksRead;

/**
 * The tasks of each agent the visit opens, under its own key and read only when selected; an inbox member reads none.
 *
 * @deprecated
 */
final readonly class TaskPanelReader implements SharedPageDataProvider
{
    public const string AGENT_TASKS = 'agentTasks';

    public function __construct(
        private CurrentActor $actors,
        private OccurrenceSelection $occurrences,
        private AgentTasksRead $agentTasks,
    ) {}

    public function props(): array
    {
        if (! $this->isAgentAuthorityViewer()) {
            return [];
        }

        return $this->occurrences->ofRecords(self::AGENT_TASKS, 'agentTasks', $this->agentTasks->of(...));
    }

    private function isAgentAuthorityViewer(): bool
    {
        return $this->actors->hasActor() && ! $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
