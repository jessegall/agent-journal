<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner stops an agent's running session.
 */
#[TestsRoute('POST', 'agents.stop')]
final class StopAgentControllerStopPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->expects(StopAgentCommand::class, ['agentId' => $agent->id]);
    }
}
