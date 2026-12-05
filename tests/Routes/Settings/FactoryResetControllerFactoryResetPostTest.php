<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Installation\Commands\FactoryReset\FactoryResetCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner asks for a factory reset from Settings › System with the sentence typed in the dialog.
 */
#[TestsRoute('POST', 'settings.factory-reset')]
final class FactoryResetControllerFactoryResetPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('settings-factory-reset', [])
            ->expects(FactoryResetCommand::class, ['typedConfirmation' => FactoryResetCommand::CONFIRMATION]);
    }
}
