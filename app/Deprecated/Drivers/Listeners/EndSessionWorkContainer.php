<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Events\SessionClosed;

/**
 * Removes a closed session's work container once the close is committed, ending the watched processes it still ran:
 * they outlive a turn, never their session.
 *
 * @deprecated
 */
final readonly class EndSessionWorkContainer implements Listener
{
    public function __construct(private AgentContainerService $containers) {}

    public function handle(SessionClosed $event): void
    {
        $session = AgentSessionResolver::one($event->sessionId)->resolve();

        $this->containers->endWork($session);
    }
}
