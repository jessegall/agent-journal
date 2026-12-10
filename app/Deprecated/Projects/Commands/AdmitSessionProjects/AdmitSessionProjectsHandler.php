<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\AdmitSessionProjects;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;

/**
 * Puts each of the session's projects on its stack, with the folder the project has in the container.
 *
 * @deprecated
 */
final readonly class AdmitSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Load('projects')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(AdmitSessionProjectsCommand $command): void
    {
        $records = $this->session->byId($command->sessionId)->resolve()->projects;
        $projectIds = $records->pluck('project_id')->all();
        $projects = ProjectResolver::collection($projectIds)->resolve()->keyBy('id');

        foreach ($records as $record) {
            $record->admit($projects[$record->project_id]->container_folder);
        }
    }
}
