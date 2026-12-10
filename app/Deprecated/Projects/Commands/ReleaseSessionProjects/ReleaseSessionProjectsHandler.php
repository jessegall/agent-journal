<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ReleaseSessionProjects;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;

/**
 * Takes each project's state off a session that took its projects.
 *
 * @deprecated
 */
final readonly class ReleaseSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Load('projects')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(ReleaseSessionProjectsCommand $command): void
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        // A session that never had a turn admitted never took its projects.
        if (! $session->hasTakenTurns()) {
            return;
        }

        foreach ($session->projects as $record) {
            $record->release();
        }
    }
}
