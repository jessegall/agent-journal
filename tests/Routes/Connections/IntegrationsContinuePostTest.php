<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\ContinueIntegration\ContinueIntegrationCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner goes on with a Connect waiting for its application; the address of the next step is flashed back.
 */
#[TestsRoute('POST', 'connections.integrations.continue')]
final class IntegrationsContinuePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['attempt' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R'])
            ->reply(ContinueIntegrationCommand::class, 'https://callbacks.example/integrations/callback/handoff/code')
            ->expects(ContinueIntegrationCommand::class, ['attemptId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4R']);
    }
}
