<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Models\Agent;

/**
 * The request that renames an agent.
 */
final class UpdateAgentRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * The change the request asks for.
     */
    public function update(): UpdateAgentData
    {
        return UpdateAgentData::from($this->validated());
    }

    /**
     * The agent the address names; not found when it does not exist.
     */
    public function record(): Agent
    {
        return $this->store(AgentsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the agent's id.
     */
    protected function routeParameter(): string
    {
        return 'agent';
    }
}
