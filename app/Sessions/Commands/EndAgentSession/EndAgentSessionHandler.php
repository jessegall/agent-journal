<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\States\Support\SessionStateLifecycle;
use Carbon\CarbonImmutable;

/**
 * Closes the session's states and marks it ended now.
 */
final readonly class EndAgentSessionHandler implements CommandHandler
{
    public function __construct(
        private SessionStateLifecycle $states,
    ) {}

    public function handle(EndAgentSessionCommand $command): void
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        $this->states->close($session->target);
        $session->endAt(CarbonImmutable::now());
    }
}
