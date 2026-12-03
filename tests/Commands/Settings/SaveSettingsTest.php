<?php

declare(strict_types=1);

namespace Tests\Commands\Settings;

use App\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\Dtos\SubmittedSetting;
use App\Settings\Exceptions\SettingsConflict;
use App\Settings\SettingsValues;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner saves the settings page as one action: a changed value is set at the revision the page read and the new
 * revision returned, a value the setting already holds is not sent and the revision stays, and a page read at an
 * older revision is refused with nothing changed.
 */
#[TestsCommand(SaveSettingsCommand::class)]
final class SaveSettingsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string NAME = 'Renamed';

    public function test_a_changed_value_is_set_and_the_new_revision_returned(): void
    {
        $this->journal->owner();

        $revision = $this->journal->asOwner($this->save(self::NAME, 0));

        $this->assertSame(1, $revision);
        $this->assertSame(self::NAME, $this->displayName());
    }

    public function test_a_value_the_setting_holds_sends_nothing(): void
    {
        $this->journal->owner();
        $held = $this->displayName();

        $this->assertSame(0, $this->journal->asOwner($this->save($held, 0)));
    }

    public function test_a_page_read_at_an_older_revision_is_refused_with_nothing_changed(): void
    {
        $this->journal->owner();
        $this->journal->asOwner($this->save(self::NAME, 0));

        $this->assertThrows(fn () => $this->journal->asOwner($this->save('Stale', 0)), SettingsConflict::class);

        $this->assertSame(self::NAME, $this->displayName());
    }

    private function save(string $name, int $revision): SaveSettingsCommand
    {
        return new SaveSettingsCommand('Core', [new SubmittedSetting('display_name', $name)], $revision);
    }

    private function displayName(): string
    {
        return $this->journal->asOwnerReading(function (): string {
            $general = $this->app->make(SettingsCatalogue::class)->owner('Core')->groups[0];

            return SettingsValues::textOf($general->settings[0]);
        });
    }
}
