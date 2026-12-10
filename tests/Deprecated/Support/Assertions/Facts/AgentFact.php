<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions\Facts;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use Tests\Deprecated\Support\Assertions\Contracts\FactScope;
use Tests\Deprecated\Support\Assertions\Facts\SessionFact;

/**
 * An agent of the test as a test asserts it: its name and its newest session, read when asked.
 */
final readonly class AgentFact implements FactScope
{
    public function __construct(private Agent $agent) {}

    public function facts(): array
    {
        return [
            'name' => $this->agent->name,
            'session' => fn () => $this->newestSession() === null ? null : new SessionFact($this->newestSession()->id),
        ];
    }

    private function newestSession(): AgentSession|null
    {
        return AgentSession::query()
            ->withoutGlobalScopes()
            ->where('agent_id', $this->agent->id)
            ->latest('id')
            ->first();
    }
}
