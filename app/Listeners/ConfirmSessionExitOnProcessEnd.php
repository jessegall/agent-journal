<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Hosts\Contracts\HostProcessEndEvent;
use App\Models\Agents\AgentSession;
use App\Models\Hosts\HostProcess;
use App\Sessions\StartHeartbeats;

/**
 * A session the journal ended on an inference has its exit proven once its host reports the last of its processes
 * ended or gone, as a heartbeat that leaves it out or the inventory after a restart says.
 */
final readonly class ConfirmSessionExitOnProcessEnd implements Listener
{
    public function __construct(private StartHeartbeats $heartbeats) {}

    public function handle(HostProcessEndEvent $fact): void
    {
        if ($fact->sessionId === null) {
            return;
        }

        $session = AgentSession::query()->findOrFail($fact->sessionId);

        if (! $session->hasEnded() || $session->hasConfirmedExit() || HostProcess::hasLiveOfSession($session->id)) {
            return;
        }

        $this->heartbeats->confirmExit($session);
    }
}
