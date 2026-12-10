<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner gives an agent a project's folder in the mode chosen; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.agents.choose')]
final class GiveProjectToAgentControllerProjectsAgentsChoosePostTest extends GuardedRouteEntryTestCase
{
    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $project = $journal->owner()->user('Member')->linkedFolder('/Users/lee/tunler', 'lees-mac')->project_id;

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $project, 'agent' => self::AGENT])
            ->payload(['mode' => WorkspaceMode::Worktree->value])
            ->expects(GiveProjectToAgentCommand::class, [
                'projectId' => $project,
                'agentId' => self::AGENT,
                'mode' => WorkspaceMode::Worktree,
            ])
            ->hiddenFrom('Member');
    }
}
