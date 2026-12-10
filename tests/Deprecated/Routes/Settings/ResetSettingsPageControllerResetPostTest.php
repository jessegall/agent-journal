<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Settings\Commands\ResetSettingsOverrides\ResetSettingsOverridesCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner resets one group of the settings page as one action, at the revision the page holds.
 */
#[TestsRoute('POST', 'settings.reset')]
final class ResetSettingsPageControllerResetPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('settings-reset', [])
            ->reply(ResetSettingsOverridesCommand::class, 1)
            ->expects(ResetSettingsOverridesCommand::class, [
                'owner' => 'Core',
                'group' => 'general',
                'expectedRevision' => 0,
            ]);
    }
}
