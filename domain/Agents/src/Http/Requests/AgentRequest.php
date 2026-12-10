<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Agents\AgentsStore;
use Domain\Agents\Models\Agent;

/**
 * The request of a page about one agent.
 */
final class AgentRequest extends RecordRequest
{
    protected const string PARAMETER = 'agent';

    /**
     * The agent the address names; not found when it does not exist.
     */
    public function record(): Agent
    {
        return $this->store(AgentsStore::class)->findOrFail($this->recordId());
    }
}
