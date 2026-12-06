<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Domains\Contracts\DomainAvailability;
use App\Http\Pages\AppContext\Contracts\ShellProps;
use App\Http\Sharing\PanelReadProps;
use Domain\Tasks\Data\AgentTasksInput;
use Domain\Tasks\Http\Loaders\AgentTasksLoader;

/**
 * Optional reads for Tasks's panels.
 */
final readonly class TasksReadProps implements ShellProps
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProps $reads,
        private DomainAvailability $domains,
        private AgentTasksLoader $agentTasks,
    ) {}

    public function props(): array
    {
        if (! $this->reads->hasRequest() || ! $this->actors->hasActor() || ! $this->domains->isEnabled('Tasks')) {
            return [];
        }

        if ($this->actors->authority() instanceof InboxMemberAuthority) {
            return [];
        }

        return [
            'agentTasks' => $this->reads->portion(AgentTasksInput::class, $this->agentTasks->__invoke(...)),
        ];
    }
}
