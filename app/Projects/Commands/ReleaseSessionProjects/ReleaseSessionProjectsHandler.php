<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReleaseSessionProjects;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;


/**
 * Takes each project's state off a session that took its projects.
 */
final readonly class ReleaseSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('projects')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(ReleaseSessionProjectsCommand $command): void
    {
        $session = $this->session->resolve();

        // A session that never had a turn admitted never took its projects.
        if (! $session->hasTakenTurns()) {
            return;
        }

        foreach ($session->projects as $record) {
            $record->release();
        }
    }
}
