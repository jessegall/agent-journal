<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\Sharing\PanelReadProvider;
use Domain\Tasks\Data\AgentTasksInput;
use Domain\Tasks\Http\Loaders\AgentTasksLoader;

/**
 * Optional reads for Tasks's panels.
 */
final readonly class TaskPanelReader implements SharedPageDataProvider
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProvider $reads,
        private AgentTasksLoader $agentTasks,
    ) {}

    public function props(): array
    {
        if ($this->hasNoActingRequest()) {
            return [];
        }

        if ($this->hasInboxMemberAuthority()) {
            return [];
        }

        return [
            'agentTasks' => $this->reads->portion(AgentTasksInput::class, $this->agentTasks->__invoke(...)),
        ];
    }

    private function hasNoActingRequest(): bool
    {
        return ! $this->reads->hasRequest() || ! $this->actors->hasActor();
    }

    private function hasInboxMemberAuthority(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
