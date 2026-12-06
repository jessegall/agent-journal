<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\States\Support\SessionStateLifecycle;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Releases the session's projects, closes its states and marks it ended now.
 */
#[AtomicChildren('A session that ends lets go of its projects in the same change.')]
final readonly class EndAgentSessionHandler implements CommandHandler
{
    public function __construct(
        private SessionStateLifecycle $states,
    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        yield new ReleaseSessionProjectsCommand($session->id);

        $this->states->close($session->target);
        $session->endAt(CarbonImmutable::now());
    }
}
