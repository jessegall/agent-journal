<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner deletes an agent from the Agents page.
 */
#[TestsRoute('POST', 'agents.delete')]
final class DeleteAgentControllerDeletePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');
        $journal->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->expects(DeleteAgentCommand::class, ['agentId' => $agent->id])
            ->hiddenFrom('Member');
    }
}
