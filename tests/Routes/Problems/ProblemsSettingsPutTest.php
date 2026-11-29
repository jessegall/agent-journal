<?php

declare(strict_types=1);

namespace Tests\Routes\Problems;

use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Values\SettingsChange;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The console's switch writes the same revisioned Fix known problems myself setting as Settings (story 'An owner
 * changes Settings in another tab'); anyone else is refused before the route.
 */
#[TestsRoute('PUT', 'problems.settings')]
final class ProblemsSettingsPutTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['enabled' => false, 'revision' => 0])
            ->expects(SetBooleanSettingCommand::class, ['isEnabled' => false, 'expectedRevision' => 0])
            ->reply(SetBooleanSettingCommand::class, new SettingsChange('Core', 1, SettingsOutcome::Changed))
            ->hiddenFrom('Member');
    }
}
