<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions\Facts;

use App\Agents\Models\AgentSession;
use Tests\Deprecated\Support\Assertions\Contracts\FactScope;

/**
 * An agent's session as a test asserts it: its status, its last heartbeat and since when it is silent.
 */
final readonly class SessionFact implements FactScope
{
    public function __construct(private string $sessionId) {}

    public function facts(): array
    {
        $session = AgentSession::query()->withoutGlobalScopes()->whereKey($this->sessionId)->sole();

        return [
            'status' => $session->status,
            'lastHeartbeat' => $session->last_heartbeat_at,
            'endedAt' => $session->ended_at,
        ];
    }
}
