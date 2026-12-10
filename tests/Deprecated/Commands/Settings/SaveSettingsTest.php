<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Dtos\SubmittedSetting;
use App\Deprecated\Settings\Exceptions\SettingsConflict;
use App\Deprecated\Settings\SettingValuePresentation;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner saves the settings page as one action: a changed value is set at the revision the page read and the new
 * revision returned, a value the setting already holds is not sent and the revision stays, and a page read at an
 * older revision is refused with nothing changed; a whole-number choice is set to the key chosen.
 */
#[TestsCommand(SaveSettingsCommand::class)]
final class SaveSettingsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string NAME = 'Renamed';

    private const string REPORTING_OWNER = 'Reporting';

    private const string INTERVAL_KEY = 'interval_hours';

    private const string SELECTED_INTERVAL = '12';

    /**
     * The installed domains, so the Reporting domain's whole-number choice is there to save.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    public function test_a_changed_value_is_set_and_the_new_revision_returned(): void
    {
        $this->journal->owner();

        $revision = $this->journal->asOwner($this->save(self::NAME, 0))->get();

        $this->assertSame(1, $revision);
        $this->assertSame(self::NAME, $this->displayName());
    }

    public function test_a_value_the_setting_holds_sends_nothing(): void
    {
        $this->journal->owner();
        $held = $this->displayName();

        $this->assertSame(0, $this->journal->asOwner($this->save($held, 0))->get());
    }

    public function test_a_page_read_at_an_older_revision_is_refused_with_nothing_changed(): void
    {
        $this->journal->owner();
        $this->journal->asOwner($this->save(self::NAME, 0));

        $this->assertThrows(fn () => $this->journal->asOwner($this->save('Stale', 0)), SettingsConflict::class);

        $this->assertSame(self::NAME, $this->displayName());
    }

    public function test_a_whole_number_choice_is_set_to_the_selected_key(): void
    {
        $this->journal->owner();
        $interval = new SubmittedSetting(self::INTERVAL_KEY, self::SELECTED_INTERVAL);

        $this->journal->asOwner(new SaveSettingsCommand(self::REPORTING_OWNER, [$interval], 0));

        $this->assertSame(self::SELECTED_INTERVAL, $this->intervalText());
    }

    private function save(string $name, int $revision): SaveSettingsCommand
    {
        return new SaveSettingsCommand('Core', [new SubmittedSetting('display_name', $name)], $revision);
    }

    private function displayName(): string
    {
        return $this->journal->asOwnerReading(function (): string {
            $general = $this->app->make(SettingsCatalogue::class)->owner('Core')->groups[0];

            return SettingValuePresentation::textOf($general->settings[0]);
        });
    }

    private function intervalText(): string
    {
        return $this->journal->asOwnerReading($this->readInterval(...));
    }

    private function readInterval(): string
    {
        foreach ($this->app->make(SettingsCatalogue::class)->owner(self::REPORTING_OWNER)->groups as $group) {
            foreach ($group->settings as $setting) {
                if ($setting->identity->key === self::INTERVAL_KEY) {
                    return SettingValuePresentation::textOf($setting);
                }
            }
        }

        $this->fail('The reporting interval setting is missing.');
    }
}
