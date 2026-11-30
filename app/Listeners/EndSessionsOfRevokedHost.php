<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Events\Connections\HostRevoked;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionProcess;
use App\Sessions\StartHeartbeats;

/** Ends each session still running on a revoked host, which can report none of its processes again. */
final readonly class EndSessionsOfRevokedHost implements Listener
{
    private const string EVIDENCE = 'its host was revoked, so none of its processes can be reported again';

    public function __construct(private StartHeartbeats $heartbeats) {}

    public function handle(HostRevoked $fact): void
    {
        foreach (SessionProcess::resolveUnresolvedSessionIdsOn($fact->hostId) as $sessionId) {
            $session = AgentSession::query()->findOrFail($sessionId);

            if (! $session->hasEnded()) {
                $this->heartbeats->endUnconfirmed($session, self::EVIDENCE);
            }
        }
    }
}
