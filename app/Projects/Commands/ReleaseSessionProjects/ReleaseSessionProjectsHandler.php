<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReleaseSessionProjects;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Takes each project's state off a session that took its projects.
 */
final readonly class ReleaseSessionProjectsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionProjectResolver $project,

        #[Resolver]
        private SessionTurnResolver $turn,

    ) {}

    /**
     * Takes each project's state off a session whose container is confirmed gone, while the session still runs.
     */
    public function handle(ReleaseSessionProjectsCommand $command): void
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        // A session that never had a turn admitted never took its projects.
        if (! $this->turn->hasAnyInSession($session->id)->resolve()) {
            return;
        }

        foreach (array_values($this->project->forSession($session->id)->many()->resolve()->all()) as $record) {
            $record->release();
        }
    }
}
