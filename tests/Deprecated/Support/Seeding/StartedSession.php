<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Models\AgentSession;

/**
 * A session the test journal opened for an agent, with the token its runs' calls sign with.
 */
final readonly class StartedSession
{
    public function __construct(public AgentSession $session, public string $token) {}
}
