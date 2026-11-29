<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\CancelIntegration\CancelIntegrationCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner cancels a Connect.
 */
#[TestsRoute('POST', 'connections.integrations.cancel')]
final class IntegrationsCancelPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['attempt' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R'])
            ->expects(CancelIntegrationCommand::class, ['attemptId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R']);
    }
}
