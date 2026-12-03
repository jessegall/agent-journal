<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Projects\Enums\WorkspaceMode;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner gives an agent a project's folder in the mode chosen; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.agents.choose')]
final class GiveProjectToAgentControllerProjectsAgentsChoosePostTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT, 'agent' => self::AGENT])
            ->payload(['mode' => WorkspaceMode::Worktree->value])
            ->expects(GiveProjectToAgentCommand::class, [
                'projectId' => self::PROJECT,
                'agentId' => self::AGENT,
                'mode' => WorkspaceMode::Worktree,
            ])
            ->hiddenFrom('Member');
    }
}
