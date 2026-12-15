<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Enums\VersionStatus;
use App\Http\Pages\Settings\UpdatesSettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(UpdatesSettingsPage::class)]
final class UpdatesSettingsPageTest extends EngineTestCase
{
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEWEST = '2222222bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_the_updates_section_shows_only_its_settings_and_is_marked_in_the_sidebar(): void
    {
        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Updates->value)
            ->where('section.title', SettingGroup::Updates->label())
            ->where('section.line', SettingGroup::Updates->line())
            ->where('section.settings', self::holdsOnlyUpdates(...))
            ->where('sectionGroups.0.links.2.href', route('settings.updates'))
            ->where('sectionGroups.0.links.2.isCurrent', true)
            ->where('sectionGroups.0.links.0.isCurrent', false)
            ->etc());
    }

    public function test_the_section_shows_the_installed_and_the_newest_version_and_offers_update_now(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning=no\nresult=updated\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('sectionComponent.path', 'pages/settings/partials/VersionSummary')
            ->where('version.fields.0.value', VersionStatus::NewerReady->label())
            ->where('version.fields.1.value', '1111111')
            ->where('version.fields.2.value', '2222222')
            ->where('version.updateAction.label', __('core.pages.settings.version.update_label'))
            ->where('version.updateAction.href', route('settings.updates.request'))
            ->etc());
    }

    public function test_the_section_shows_what_the_last_update_printed(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nrunning=no\nresult=failed\n");

        $folder = (string) config('journal.updates.folder');
        $printed = 'Building the new images';

        file_put_contents("{$folder}/last.log", "{$printed}\n");

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.lastLog', $printed)
            ->etc());
    }

    public function test_a_failed_update_shows_as_failed_and_a_newest_version_not_read_yet_as_not_known(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=\nrunning=no\nresult=failed\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::Failed->label())
            ->where('version.fields.2.value', __('core.pages.settings.version.unknown_commit'))
            ->etc());
    }

    public function test_a_running_update_shows_as_updating(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning=yes\nresult=running\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::Updating->label())
            ->etc());
    }

    /**
     * Writes the status file the host updater writes, in a folder of the test's own.
     */
    private function writeStatus(string $status): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir($folder);

        file_put_contents("{$folder}/status", $status);
    }

    /**
     * Whether the section holds settings, every one of them an update setting.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlyUpdates(Collection $settings): bool
    {
        return $settings->pluck('group')->unique()->values()->all() === [SettingGroup::Updates->value];
    }
}
