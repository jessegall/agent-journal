<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one agent.
 */
#[Scoped]
class AgentRequest extends RecordRequest
{
    /**
     * The agent the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Agent
    {
        return once(fn (): Agent => Agent::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the agent's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'agent';
    }
}
