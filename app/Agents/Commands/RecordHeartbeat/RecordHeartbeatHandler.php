<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordHeartbeat;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

/**
 * Takes only the session's row lock, never a stack lock, checks the session may still act and records the heartbeat.
 */
final readonly class RecordHeartbeatHandler implements CommandHandler
{
    use RefusesUnusableSessions;

    public function __construct(
        private ServerClock $clock,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function handle(RecordHeartbeatCommand $command): void
    {
        $session = $this->agentSessionResolver->withTokenAndAgent($command->sessionId)->resolve();
        $this->assertUsableSession($session);

        $session->recordHeartbeatAt($this->clock->now());
    }
}
