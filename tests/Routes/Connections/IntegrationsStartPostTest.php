<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner starts a Connect; the address of its first browser step is flashed back.
 */
#[TestsRoute('POST', 'connections.integrations.start')]
final class IntegrationsStartPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $requestId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters(['provider' => 'gitlab'])
            ->payload(['requestId' => $requestId, 'baseAddress' => 'https://gitlab.com'])
            ->reply(StartIntegrationCommand::class, 'https://callbacks.example/integrations/callback/handoff/code')
            ->expects(StartIntegrationCommand::class, [
                'provider' => 'gitlab',
                'baseAddress' => 'https://gitlab.com',
                'requestId' => $requestId,
            ]);
    }
}
