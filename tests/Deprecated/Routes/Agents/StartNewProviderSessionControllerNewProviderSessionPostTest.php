<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\StartNewProviderSession\StartNewProviderSessionCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner starts a new provider session for an agent whose provider refused its last one.
 */
#[TestsRoute('POST', 'agents.new-provider-session')]
final class StartNewProviderSessionControllerNewProviderSessionPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->expects(StartNewProviderSessionCommand::class, ['agentId' => $agent->id]);
    }
}
