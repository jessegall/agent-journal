<?php

declare(strict_types=1);

namespace App\Projects\Commands\FollowAgentProjects;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Makes the session's projects those of its agent: a missing one is added, a kept one takes its new mode and one
 * the agent left is taken off.
 */
final readonly class FollowAgentProjectsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionProjectResolver $project,

        #[Resolver]
        private AgentProjectResolver $agent,

        #[Resolver]
        private SessionTurnResolver $turn,

        #[Resolver]
        private ProjectResolver $projectResolver,

    ) {}

    /**
     * The session follows its agent's projects after they changed: a project it lacks is added, one it keeps takes its
     * new mode, and one the agent left is taken off; a session that already took its projects takes the new ones too.
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function handle(FollowAgentProjectsCommand $command): void
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        $workspaces = $this->agent->desiredWorkspacesFor($session->agent_id)->resolve();
        $records = $this->sessionProjectsByProject($session);
        $hasTaken = $this->turn->hasAnyInSession($session->id)->resolve();

        foreach ($workspaces as $index => $workspace) {
            $record = $this->followedRecord($session, $records[$workspace->projectId] ?? null, $workspace, $index === 0);
            unset($records[$workspace->projectId]);

            if ($hasTaken) {
                $record->admit($this->containerFolderOf($record->project_id));
            }
        }

        foreach ($records as $record) {
            $record->leave();
        }
    }

    /**
     * The session's projects, keyed by project id.
     *
     * @return array<string, SessionProject>
     */
    private function sessionProjectsByProject(AgentSession $session): array
    {
        $records = $this->project->forSession($session->id)->many()->resolve();

        return $records->keyBy('project_id')->all();
    }

    private function followedRecord(AgentSession $session, SessionProject|null $record, ProjectWorkspace $workspace, bool $isMain): SessionProject
    {
        if ($record === null) {
            return SessionProject::create($session, $workspace, $isMain);
        }
        $containerFolder = $this->containerFolderOf($record->project_id);
        $record->changeTo($workspace, $isMain, $session->agent_id, $containerFolder);

        return $record;
    }

    private function containerFolderOf(string $projectId): string
    {
        return $this->projectResolver->one($projectId)->resolve()->container_folder;
    }
}
