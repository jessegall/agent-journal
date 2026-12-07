<?php

declare(strict_types=1);

namespace App\Projects\Commands\FollowAgentProjects;

use App\Support\Resolver\Attributes\Load;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SessionScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(SessionRecord::class, new SessionScope())]

/**
 * Makes the session's projects those of its agent: a missing one is added, a kept one takes its new mode and one
 * the agent left is taken off; a session that already took its projects takes the new ones too.
 */
final readonly class FollowAgentProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('agent', 'projects')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function handle(FollowAgentProjectsCommand $command): void
    {
        $session = $this->session->resolve();
        $records = $session->projects->keyBy('project_id')->all();
        $followed = [];

        foreach ($session->agent->desiredWorkspaces() as $index => $workspace) {
            $held = $records[$workspace->projectId] ?? null;
            $followed[$workspace->projectId] = $this->followedRecord($session, $held, $workspace, $index === 0);
        }

        $this->leave(array_diff_key($records, $followed));

        if ($session->hasTakenTurns()) {
            $this->admit($followed);
        }
    }

    /**
     * @param  array<string, SessionProject>  $records  the projects the agent left
     */
    private function leave(array $records): void
    {
        foreach ($records as $record) {
            $record->leave();
        }
    }

    /**
     * @param  array<string, SessionProject>  $records  the projects a session that took its projects now works in
     */
    private function admit(array $records): void
    {
        foreach ($records as $record) {
            $record->admit($this->containerFolderOf($record->project_id));
        }
    }

    private function followedRecord(
        AgentSession $session,
        SessionProject|null $record,
        ProjectWorkspace $workspace,
        bool $isMain,
    ): SessionProject {
        if ($record === null) {
            return SessionProject::create($session, $workspace, $isMain);
        }

        $record->changeTo($workspace, $isMain, $session->agent_id, $this->containerFolderOf($record->project_id));

        return $record;
    }

    private function containerFolderOf(string $projectId): string
    {
        return ProjectResolver::one($projectId)->resolve()->container_folder;
    }
}
