<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\RetryIntegration\RetryIntegrationCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner brings a disconnected account's waiting cleanup forward.
 */
#[TestsRoute('POST', 'connections.integrations.retry')]
final class IntegrationsRetryPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['account' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P'])
            ->expects(RetryIntegrationCommand::class, ['accountId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P']);
    }
}
