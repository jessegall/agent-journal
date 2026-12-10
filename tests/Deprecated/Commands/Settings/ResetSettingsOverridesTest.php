<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Settings;

use App\Deprecated\Settings\Commands\ResetSettingsOverrides\ResetSettingsOverridesCommand;
use App\Deprecated\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Dtos\SubmittedSetting;
use App\Deprecated\Settings\Enums\SettingSource;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner resets one group as one action: each changed setting takes its default again and the new revision is
 * returned, and a group with nothing changed keeps the revision given.
 */
#[TestsCommand(ResetSettingsOverridesCommand::class)]
final class ResetSettingsOverridesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_changed_setting_takes_its_default_again(): void
    {
        $this->journal->owner();
        $renamed = [new SubmittedSetting('display_name', 'Renamed')];
        $saved = $this->journal->asOwner(new SaveSettingsCommand('Core', $renamed, 0))->get();

        $revision = $this->journal->asOwner(new ResetSettingsOverridesCommand('Core', 'general', $saved))->get();

        $this->assertSame($saved + 1, $revision);
        $this->assertSame(SettingSource::Default, $this->displayNameSource());
    }

    public function test_a_group_with_nothing_changed_keeps_the_revision(): void
    {
        $this->journal->owner();

        $this->assertSame(0, $this->journal->asOwner(new ResetSettingsOverridesCommand('Core', 'general', 0))->get());
    }

    private function displayNameSource(): SettingSource
    {
        return $this->journal->asOwnerReading(
            fn () => $this->app->make(SettingsCatalogue::class)->owner('Core')->groups[0]->settings[0]->source,
        );
    }
}
