<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Enums\VersionStatus;
use App\Http\Pages\Settings\VersionPage;
use Inertia\Testing\AssertableInertia;

#[EngineTest(VersionPage::class)]
final class VersionPageTest extends EngineTestCase
{
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEWEST = '2222222bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_the_panel_shows_the_installed_and_the_newest_version_and_offers_update_now(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning=no\nresult=updated\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'updates')
            ->where('updates.fields.0.value', VersionStatus::NewerReady->label())
            ->where('updates.fields.1.value', '1111111')
            ->where('updates.fields.2.value', '2222222')
            ->where('updates.updateAction.label', __('core.pages.settings.updates_panel.update_label'))
            ->where('updates.updateAction.href', route('settings.updates.request'))
            ->etc());
    }

    public function test_a_failed_update_shows_as_failed_and_a_newest_version_not_read_yet_as_not_known(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=\nrunning=no\nresult=failed\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updates.fields.0.value', VersionStatus::Failed->label())
            ->where('updates.fields.2.value', __('core.pages.settings.updates_panel.unknown_commit'))
            ->etc());
    }

    public function test_a_running_update_shows_as_updating(): void
    {
        $status = 'installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning=yes\nresult=running\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('settings.updates'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updates.fields.0.value', VersionStatus::Updating->label())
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
}
