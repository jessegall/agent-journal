<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Settings\Dtos\SubmittedSetting;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner saves the settings page of one owner as one action, with the values the form sent and the revision the
 * page holds.
 */
#[TestsRoute('POST', 'settings.save')]
final class SaveSettingsPageControllerSavePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('settings-save', [])
            ->reply(SaveSettingsCommand::class, 1)
            ->expects(SaveSettingsCommand::class, [
                'owner' => 'Core',
                'settings' => [new SubmittedSetting('display_name', 'Renamed')],
                'expectedRevision' => 0,
            ]);
    }
}
