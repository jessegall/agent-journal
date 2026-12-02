<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\ChooseProjectWorkspace\ChooseProjectWorkspaceCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner moves an agent to one of its granted projects; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.agents.choose')]
final class ProjectsAgentsChoosePostTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string CHANGE = '01m7y41pesrb3jvbxmhd5ssfet';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT, 'agent' => self::AGENT])
            ->payload(['requestId' => self::CHANGE])
            ->expects(ChooseProjectWorkspaceCommand::class, [
                'agentId' => self::AGENT,
                'projectId' => self::PROJECT,
                'requestId' => self::CHANGE,
            ])
            ->hiddenFrom('Member');
    }
}
