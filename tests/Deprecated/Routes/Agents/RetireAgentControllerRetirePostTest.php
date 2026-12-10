<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Support\AssignmentResult;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner retires an agent, which gives back what it held.
 */
#[TestsRoute('POST', 'agents.retire')]
final class RetireAgentControllerRetirePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Main');

        return RouteCall::as(Caller::User)
            ->payload([
                'agentId' => $start->agent->id,
            ])
            ->reply(RetireAgentCommand::class, new AssignmentResult([], []))
            ->expects(RetireAgentCommand::class, [
                'agentId' => $start->agent->id,
            ]);
    }
}
