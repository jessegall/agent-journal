<?php

declare(strict_types=1);

namespace App\Projects\Commands\AdmitSessionProjects;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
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
        $records = $this->session->resolve()->projects;
        $projectIds = $records->pluck('project_id')->all();
        $projects = ProjectResolver::collection($projectIds)->resolve()->keyBy('id');

        foreach ($records as $record) {
            $record->admit($projects[$record->project_id]->container_folder);
        }
    }
}
