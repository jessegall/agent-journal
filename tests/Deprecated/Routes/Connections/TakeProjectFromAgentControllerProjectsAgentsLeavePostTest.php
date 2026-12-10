<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Projects\Commands\TakeProjectFromAgent\TakeProjectFromAgentCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'connections.projects.agents.leave')]
final class TakeProjectFromAgentControllerProjectsAgentsLeavePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->project('Manual')->idleAgent('Writer');
        $project = $journal->projectCalled('Manual');
        $agent = $journal->agentCalled('Writer');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $project->id, 'agent' => $agent->id])
            ->expects(TakeProjectFromAgentCommand::class, ['projectId' => $project->id, 'agentId' => $agent->id])
            ->hiddenFrom('Member');
    }
}
