<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\RenameAgent\RenameAgentCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'agents.rename')]
final class RenameAgentControllerRenamePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Agent 1');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['name' => 'Writer'])
            ->expects(RenameAgentCommand::class, ['agentId' => $agent->id, 'name' => 'Writer']);
    }
}
