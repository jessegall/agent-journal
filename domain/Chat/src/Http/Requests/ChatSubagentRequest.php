<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Http\Requests\Concerns\ClosesPanelOfMissingRecord;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Override;

/**
 * A request about a subagent open in the panel beside its chat.
 */
final class ChatSubagentRequest extends RecordRequest
{
    use ClosesPanelOfMissingRecord;

    /**
     * The subagent the address names; the chat alone when it was not started in it.
     */
    #[Override]
    public function record(): AgentContract
    {
        $subject = InboxSubject::of((string) $this->route('inbox'));
        $filters = AgentFilters::startedIn($subject)->only([$this->recordId()]);

        return $this->makeApi(AgentsApi::class)->findMany($filters)->first() ?? throw $this->closedPanel();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return self::PANEL_PARAMETER;
    }
}
