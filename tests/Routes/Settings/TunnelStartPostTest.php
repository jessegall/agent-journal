<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Connections\Integrations\Commands\StartTunnel\StartTunnelCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner starts the tunnel from its settings page.
 */
#[TestsRoute('POST', 'settings.tunnel-start')]
final class TunnelStartPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->payload(['owner' => 'Core', 'group' => 'tunnel', 'revision' => 3])
            ->expects(StartTunnelCommand::class, ['expectedRevision' => 3]);
    }
}
