<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner disconnects an account at the generation their page showed.
 */
#[TestsRoute('DELETE', 'connections.integrations.disconnect')]
final class IntegrationsDisconnectDeleteTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['account' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P'])
            ->payload(['generation' => 2])
            ->reply(DisconnectIntegrationCommand::class, IntegrationAccountStatus::Disconnecting)
            ->expects(DisconnectIntegrationCommand::class, ['accountId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4P', 'generation' => 2]);
    }
}
