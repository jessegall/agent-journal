<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\ReconnectIntegration\ReconnectIntegrationCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner connects an account again; the address of its first browser step is flashed back.
 */
#[TestsRoute('POST', 'connections.integrations.reconnect')]
final class IntegrationsReconnectPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $requestId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters(['account' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P'])
            ->payload(['requestId' => $requestId])
            ->reply(ReconnectIntegrationCommand::class, 'https://callbacks.example/integrations/callback/handoff/code')
            ->expects(ReconnectIntegrationCommand::class, ['accountId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P', 'requestId' => $requestId]);
    }
}
