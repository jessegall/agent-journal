<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Models\Agents\AgentSession;

/**
 * A session the test journal opened for an agent, with the token its runs' calls sign with.
 */
final readonly class StartedSession
{
    public function __construct(public AgentSession $session, public string $token) {}
}
