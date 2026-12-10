<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Installation\Commands\FactoryReset\FactoryResetCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner asks for a factory reset from Settings › System through the dialog.
 */
#[TestsRoute('POST', 'settings.factory-reset')]
final class FactoryResetControllerFactoryResetPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('settings-factory-reset', [])
            ->expects(FactoryResetCommand::class);
    }
}
