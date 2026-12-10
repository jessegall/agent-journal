<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands\Settings;

use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\SettingsSource;
use App\Settings\Data\SettingsChange;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Dtos\GroupReference;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Exceptions\SettingsConflict;
use App\Settings\Exceptions\SettingStorageInvalid;
use App\Settings\Storage\EncodedEntry;
use App\Settings\Storage\EncodedValue;
use App\Support\Storage\SettingsDocument;
use Domain\Rules\RulesDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\InstallsCommandModules;
use Tests\Deprecated\Support\Settings\ChangesReviewsSettings;
use Tests\Deprecated\Support\Settings\UsesReviewsSettings;
use Tests\Deprecated\TestCase;

/**
 * Switching a group off once changes it and again changes nothing, switching it back on keeps every saved setting,
 * letting it follow its default clears an invalid switch, and a stale revision is refused.
 */
#[TestsCommand(SwitchSettingGroupCommand::class)]
final class SwitchSettingGroupTest extends TestCase
{
    use ChangesReviewsSettings;
    use CommitsHookRecords;
    use InstallsCommandModules;
    use UsesReviewsSettings;

    /**
     * Rules, which the Notes test module requires.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    /**
     * The bus commits the settings commands for real, so this table is emptied around each test.
     */
    private const array TABLES = ['settings_records'];

    public function test_a_group_is_switched_off_once(): void
    {
        $first = $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 0));
        $again = $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 1));

        $this->assertChange(SettingsOutcome::Changed, 1, $first);
        $this->assertChange(SettingsOutcome::Unchanged, 1, $again);

        $this->app->forgetScopedInstances();
        $group = $this->app->make(SettingsSource::class)->group($this->reviews->review);
        $this->assertInstanceOf(DisabledSettingsGroup::class, $group);
    }

    public function test_a_stale_revision_is_refused(): void
    {
        $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 0));

        $this->assertRefused(SettingsConflict::class, new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 0));
    }

    public function test_switching_a_group_off_and_on_keeps_every_saved_setting(): void
    {
        $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 0));
        $this->runCommand($this->commands->stringChoice($this->reviews->summaryStyle, 'long', 1));

        $this->assertChange(
            SettingsOutcome::Changed,
            3,
            $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 2)),
        );

        $this->assertChange(
            SettingsOutcome::Unchanged,
            3,
            $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 3)),
        );

        $this->assertChange(
            SettingsOutcome::Changed,
            4,
            $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::On, 3)),
        );

        $review = $this->reviewGroup();
        $this->assertSame(4, $review->integer($this->reviews->retryLimit));
        $this->assertSame('long', $review->choice($this->reviews->summaryStyle));
    }

    public function test_resetting_an_invalid_switch_makes_the_group_follow_its_default_with_its_settings_intact(): void
    {
        $this->storeDirectly(fn (SettingsDocument $document) => $document
            ->withToggle(new EncodedEntry('review', EncodedValue::of('on')))
            ->withSetting(new EncodedEntry('retry_limit', EncodedValue::of(6))));

        $this->assertRefused(SettingStorageInvalid::class, $this->commands->integer($this->reviews->retryLimit, 4, 1));

        $this->assertChange(
            SettingsOutcome::Changed,
            2,
            $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Inherit, 1)),
        );

        $this->assertChange(
            SettingsOutcome::Unchanged,
            2,
            $this->runCommand(new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Inherit, 2)),
        );

        $this->assertSame(6, $this->reviewGroup()->integer($this->reviews->retryLimit));
    }

    private function assertChange(SettingsOutcome $outcome, int $revision, SettingsChange $change): void
    {
        $this->assertSame(['Reviews', $revision, $outcome], [$change->owner, $change->revision, $change->outcome]);
    }

    private function reviewGroup(): EnabledSettingsGroup
    {
        $this->app->forgetScopedInstances();
        $group = $this->app->make(SettingsSource::class)->group($this->reviews->review);
        $this->assertInstanceOf(EnabledSettingsGroup::class, $group);

        return $group;
    }
}
