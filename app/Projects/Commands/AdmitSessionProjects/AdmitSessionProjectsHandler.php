<?php

declare(strict_types=1);

namespace App\Projects\Commands\AdmitSessionProjects;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Agents\Models\AgentSession;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;

/**
 * Puts each of the session's projects on its stack, with the folder the project has in the container.
 */
final readonly class AdmitSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('projects')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(AdmitSessionProjectsCommand $command): void
    {
        foreach ($this->session->resolve()->projects as $record) {
            $record->admit(ProjectResolver::one($record->project_id)->resolve()->container_folder);
        }
    }
}
