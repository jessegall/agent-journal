<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Enums\SettingsOutcome;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner switches a settings group on or off: the group is enabled or disabled at the revision the page holds.
 */
#[TestsRoute('POST', 'settings.switch')]
final class SwitchSettingsGroupPageControllerSwitchPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::recorded('settings-switch', [])
            ->reply(SwitchSettingGroupCommand::class, new SettingsChange('Core', 1, SettingsOutcome::Changed))
            ->expects(SwitchSettingGroupCommand::class, [
                'group' => new GroupReference('Core', 'domain_reminders'),
                'expectedRevision' => 0,
            ]);
    }

    public function test_a_group_switched_off_is_disabled(): void
    {
        $call = RouteCall::as(Caller::User)
            ->payload([
                'owner' => 'Core',
                'group' => 'domain_reminders',
                'revision' => 0,
                'enabled' => '0',
            ])
            ->reply(SwitchSettingGroupCommand::class, new SettingsChange('Core', 1, SettingsOutcome::Changed))
            ->expects(SwitchSettingGroupCommand::class, [
                'group' => new GroupReference('Core', 'domain_reminders'),
                'expectedRevision' => 0,
            ]);
        $this->journal->owner();

        $this->assertReachedAndDispatchesItsCommands($call);
    }
}
