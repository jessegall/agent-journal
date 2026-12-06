<?php

declare(strict_types=1);

namespace App\Projects\Commands\AdmitSessionProjects;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Puts each of the session's projects on its stack, with the folder the project has in the container.
 */
final readonly class AdmitSessionProjectsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionProjectResolver $project,

        #[Resolver]
        private ProjectResolver $projectResolver,

    ) {}

    /**
     * Puts each project's state on the session's stack with its first admitted turn; a later turn finds them there.
     */
    public function handle(AdmitSessionProjectsCommand $command): void
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        foreach (array_values($this->project->forSession($session->id)->many()->resolve()->all()) as $record) {
            $record->admit($this->containerFolderOf($record->project_id));
        }
    }

    private function containerFolderOf(string $projectId): string
    {
        return $this->projectResolver->one($projectId)->resolve()->container_folder;
    }
}
