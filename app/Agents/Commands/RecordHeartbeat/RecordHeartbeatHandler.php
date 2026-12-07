<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordHeartbeat;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;

/**
 * Takes only the session's row lock, never a stack lock, checks the session may still act and records the heartbeat.
 */
final readonly class RecordHeartbeatHandler implements CommandHandler
{
    use RefusesUnusableSessions;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('sessionToken', 'agent')]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RecordHeartbeatCommand $command): void
    {
        $session = $this->session->resolve();
        $this->assertUsableSession($session);

        $session->recordHeartbeatAt($this->clock->now());
    }
}
