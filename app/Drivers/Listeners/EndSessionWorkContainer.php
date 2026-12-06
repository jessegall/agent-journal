<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\SessionClosed;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Removes a closed session's work container once the close is committed, ending the watched processes it still ran:
 * they outlive a turn, never their session.
 */
final readonly class EndSessionWorkContainer implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private AgentContainerService $containers,

    ) {}

    public function handle(SessionClosed $event): void
    {
        $this->containers->endWork($this->session->one($event->sessionId)->resolve());
    }
}
