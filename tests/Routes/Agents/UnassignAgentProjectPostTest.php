<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\UnassignAgentProject\UnassignAgentProjectCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Values\AgentProjectReceipt;
use App\Values\ProjectOwner;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'agents.project.unassign')]
final class UnassignAgentProjectPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->idleAgent('Main')->agentCalled('Main');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['seenRevision' => 0, 'seenChange' => 'none'])
            ->reply(UnassignAgentProjectCommand::class, new AgentProjectReceipt(
                $agent->id,
                ProjectOwner::global(),
                AgentProjectOutcome::Applied,
                false,
            ))
            ->expects(UnassignAgentProjectCommand::class);
    }
}
