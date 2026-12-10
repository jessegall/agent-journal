<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\RetryProviderSession\RetryProviderSessionCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner resumes the same provider session of an agent whose provider refused it.
 */
#[TestsRoute('POST', 'agents.retry-provider-session')]
final class RetryProviderSessionControllerRetryProviderSessionPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->expects(RetryProviderSessionCommand::class, ['agentId' => $agent->id]);
    }
}
