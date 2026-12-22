<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request for the projects of one agent.
 */
#[Scoped]
final class AgentProjectsRequest extends RecordRequest
{
    /**
     * The agent the address names.
     */
    #[Override]
    public function record(): AgentContract
    {
        return $this->makeApi(AgentsApi::class)->findOrFailById($this->recordId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'agent';
    }
}
