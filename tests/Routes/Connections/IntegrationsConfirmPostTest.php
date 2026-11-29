<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\ConfirmIntegration\ConfirmIntegrationCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner confirms the provider account a Connect read.
 */
#[TestsRoute('POST', 'connections.integrations.confirm')]
final class IntegrationsConfirmPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['attempt' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R'])
            ->reply(ConfirmIntegrationCommand::class, '01JQ3X5V7Z9B2D4F6H8K0M2N4P')
            ->expects(ConfirmIntegrationCommand::class, ['attemptId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R']);
    }
}
