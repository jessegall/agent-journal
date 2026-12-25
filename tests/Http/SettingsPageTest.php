<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\InstallationName;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\Settings;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Engine\Updates\Enums\VersionStatus;
use App\Engine\Updates\Events\UpdateEvent;
use App\Engine\Updates\UpdateFolder;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\UpdateLogDialog;
use App\Http\Enums\IconStatus;
use App\Http\Live\LiveGroup;
use App\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(SettingsPage::class)]
final class SettingsPageTest extends EngineTestCase
{
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEWEST = '2222222bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_the_settings_open_on_the_system_section_with_only_its_settings(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::System->value)
            ->where('section.title', SettingGroup::System->label())
            ->where('section.line', SettingGroup::System->line())
            ->where('section.settings', self::holdsOnlySystem(...))
            ->where('section.settingsLabel', null)
            ->where('sectionComponent.path', 'pages/settings/partials/SystemSummary')
            ->where('sectionFooterComponent.path', 'pages/settings/partials/SystemDanger')
            ->where('danger.title', __('core.pages.settings.danger.title'))
            ->where('danger.actions.0.title', __('core.pages.settings.danger.reset_settings.title'))
            ->where('danger.actions.1.title', __('core.pages.settings.danger.factory_reset.title'))
            ->where('danger.actions.1.action.isDangerous', true)
            ->where('danger.actions.1.action.dialog.key', DialogReferenceData::to(RequestFactoryResetCommand::class)->key)
            ->where('danger.forms.0.url', route('settings.factory-reset'))
            ->where('danger.forms.0.fields.0.type', 'password')
            ->where('searchLabel', __('core.pages.settings.search_label'))
            ->where('panel.tabs', [])
            ->missing('searchSections')
            ->where('emptyText', __('core.pages.settings.empty_text'))
            ->etc());
    }

    public function test_the_sidebar_holds_the_system_section_then_every_domain_then_the_diagnostics(): void
    {
        $this->actor();

        $count = count($this->app->make(DomainRegistry::class)->listed());

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sectionGroups', 3)
            ->where('sectionGroups.0.label', __('core.pages.settings.groups.journal'))
            ->has('sectionGroups.0.links', 2)
            ->where('sectionGroups.0.links.0.label', SettingGroup::System->label())
            ->where('sectionGroups.0.links.1.label', SettingGroup::Resources->label())
            ->where('sectionGroups.0.links.0.href', route('settings'))
            ->where('sectionGroups.0.links.0.isCurrent', true)
            ->where('sectionGroups.1.label', __('core.pages.settings.groups.domains'))
            ->has('sectionGroups.1.links', $count)
            ->where('sectionGroups.2.label', __('core.pages.settings.groups.diagnostics'))
            ->etc());
    }

    public function test_the_system_section_shows_the_installed_and_the_newest_version_and_offers_update_now(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning=no\nresult=updated\n");

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::NewerReady->label())
            ->where('version.fields.1.value', '1111111')
            ->where('version.fields.2.value', '2222222')
            ->where('version.updateAction.href', route('settings.updates.request'))
            ->where('version.updateAction.disabledReason', null)
            ->etc());
    }

    public function test_only_in_development_the_version_says_where_the_code_comes_from(): void
    {
        $this->actor();

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page->has('version.fields', 5));

        config(['app.env' => 'local']);

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.3.value', __('core.pages.settings.version.project_files')));

        config(['journal.developer.source_folder' => '/checkouts/journal']);

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.3.value', __('core.pages.settings.version.own_copy')));
    }

    public function test_the_system_page_says_which_version_of_each_driver_agents_run_on(): void
    {
        $this->actor();

        $releases = $this->app->make(DriverReleaseLog::class);

        $releases->keep('codex', new DriverLock('@openai/codex', '99.0.0', '{}', '{}'));

        $shown = $this->versionShownOf('Codex');

        $this->assertStringContainsString('99.0.0 soon', $shown);

        $releases->refuse('codex', '99.0.0', 'It does not start.');

        $this->assertStringContainsString('99.0.0 failed', $this->versionShownOf('Codex'));
        $this->assertStringNotContainsString('·', $this->versionShownOf('Claude'));
    }

    /**
     * What the system page says of the driver.
     */
    private function versionShownOf(string $driver): string
    {
        $fields = $this->get(route('settings'))->inertiaProps('version.fields');

        return array_column($fields, 'value', 'label')[$driver];
    }

    public function test_update_now_is_off_while_the_newest_version_runs(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nnewest=".self::INSTALLED."\nrunning=no\nresult=updated\n");

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::UpToDate->label())
            ->where('version.updateAction.disabledReason', __('core.pages.settings.version.up_to_date'))
            ->etc());
    }

    public function test_update_now_stays_on_while_the_newest_version_is_not_known(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nnewest=\nrunning=no\nresult=updated\n");

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.updateAction.disabledReason', null)
            ->etc());
    }

    public function test_a_failed_update_shows_as_failed_and_its_log_is_read_only_when_it_opens(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nnewest=\nrunning=no\nresult=failed\n");

        $folder = (string) config('journal.updates.folder');
        $printed = 'Building the new images';

        file_put_contents("{$folder}/last.log", "{$printed}\n");

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::Failed->label())
            ->where('version.fields.2.value', __('core.engine.updates.commit_formatter.unknown_commit'))
            ->where('version.logAction.dialog.key', DialogReferenceData::to(UpdateLogDialog::class)->key));

        $this->assertDialog('/settings', DialogReferenceData::to(UpdateLogDialog::class), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.log', $printed));
    }

    public function test_the_system_section_offers_no_log_before_the_first_update(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nrunning=no\n");

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.logAction', null)
            ->etc());
    }

    public function test_an_update_shows_as_updating_only_while_its_updater_keeps_writing(): void
    {
        $this->writeStatus('installed='.self::INSTALLED."\nrunning=yes\nbeat=".time()."\n");

        $this->actor();

        $response = $this->get('/settings');

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::Updating->label())
            ->where('system.isUpdating', true)
            ->etc());

        $page = $response->viewData('page');
        $listeners = json_encode($page['liveProps']['version'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.'.LiveGroup::nameOf(UpdateEvent::class), $listeners);

        $this->writeStatus('installed='.self::INSTALLED."\nrunning=yes\nbeat=".(time() - 60)."\n");

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('version.fields.0.value', VersionStatus::UpToDate->label())
            ->where('system.isUpdating', false)
            ->etc());
    }

    public function test_the_system_section_lists_the_setups_with_start_and_leaves_restart_to_their_menu(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('setups.title', __('core.pages.settings.setups_index.title'))
            ->where('setups.items.0.key', 'welcome')
            ->where('setups.items.0.iconStatus', IconStatus::Open->value)
            ->where('setups.items.0.contextMenu.mark', 'setup/welcome')
            ->where('setups.items.0.actions.0.href', route('setup.connect'))
            ->has('setups.items.0.actions', 1)
            ->etc());

        $this->dispatch(
            new RecordSetupProgressCommand('welcome', RecordSetupProgressData::new(SetupRunChange::Skip, 1)),
        );

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('setups.items.0.iconStatus', IconStatus::Cancelled->value)
            ->where('setups.items.0.actions.0.href', route('setup.connect'))
            ->has('setups.items.0.actions', 1)
            ->etc());
    }

    public function test_reset_all_settings_confirms_first_and_puts_every_changed_setting_back(): void
    {
        config(['journal.updates.folder' => sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4))]);

        $this->actingOwner();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::AUTOMATIC, true));

        $notice = __('core.pages.settings.danger.reset_settings.notice');

        $keys = array_column($this->app->make(Settings::class)->all(), 'key');

        $values = [
            'keys' => $keys,
            'notice' => $notice,
        ];

        $href = ReaderActionAddress::withoutRecord(ResetSettingsCommand::class, $values);
        $off = __('core.engine.settings.declaration.off');

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.settings.1.isChanged', true)
            ->where('section.settings.1.resetLabel', __('core.engine.settings.data.reset_label', ['default' => $off]))
            ->where('danger.actions.0.action.href', $href)
            ->where('danger.actions.0.action.method', 'post')
            ->where('danger.actions.0.action.confirm', __('core.pages.settings.danger.reset_settings.confirm'))
            ->etc());

        $this->post($href)->assertRedirect();

        $this->assertFalse(SettingValue::query()->withKey(UpdateFolder::AUTOMATIC)->exists());
    }

    public function test_uninstall_opens_a_dialog_that_asks_for_the_journals_name_and_offers_docker_only_while_it_holds_nothing_else(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('danger.actions.2.title', __('core.pages.settings.danger.uninstall.title'))
            ->where('danger.actions.2.action.dialog.key', DialogReferenceData::to(RequestUninstallCommand::class)->key)
            ->where('danger.actions.2.action.isDangerous', true)
            ->where('danger.forms.1.dialog.key', DialogReferenceData::to(RequestUninstallCommand::class)->key)
            ->where('danger.forms.1.url', route('settings.uninstall'))
            ->where('danger.forms.1.fields.0.name', 'name')
            ->where('danger.forms.1.fields.1.name', 'password')
            ->has('danger.forms.1.fields', 2)
            ->etc());

        mkdir($folder, 0777, true);

        file_put_contents("{$folder}/docker-alone", "yes\n");

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('danger.forms.1.fields.2.name', 'docker')
            ->etc());
    }

    public function test_uninstall_is_refused_for_a_wrong_name_and_asked_of_the_updater_for_the_journals_own(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actingOwner();

        $this->withExceptionHandling();

        $this->post(route('settings.uninstall'), [
            'name' => 'Another',
            'password' => 'secret-words',
        ])->assertSessionHasErrors('name');

        $this->post(route('settings.uninstall'), [
            'name' => config('app.name'),
            'password' => 'wrong',
        ])->assertSessionHasErrors('password');

        $this->assertFileDoesNotExist("{$folder}/uninstall");

        $this->post(route('settings.uninstall'), [
            'name' => config('app.name'),
            'docker' => '1',
            'password' => 'secret-words',
        ])->assertRedirect();

        $this->assertSame("no\n", file_get_contents("{$folder}/uninstall"));

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('danger.actions.2.line', __('core.pages.settings.danger.uninstall.uninstalling'))
            ->etc());
    }

    public function test_a_factory_reset_asks_for_the_password_and_has_no_other_address(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config([
            'journal.updates.folder' => $folder,
            'journal.setup_code' => 'the-code',
        ]);

        $this->actingOwner();
        $this->withExceptionHandling();

        $this->post('/actions/RequestFactoryResetCommand')->assertNotFound();
        $this->post('/actions/RequestUninstallCommand', ['removesDocker' => '1'])->assertNotFound();
        $this->post(route('settings.factory-reset'), ['password' => 'wrong'])->assertSessionHasErrors('password');

        $this->assertSame([], glob("{$folder}/*") ?: []);

        $this->post(route('settings.factory-reset'), ['password' => 'secret-words'])
            ->assertRedirect()
            ->assertCookie('setup_code', 'the-code');

        $this->assertNotSame([], glob("{$folder}/*") ?: []);
    }

    public function test_the_search_reads_every_section_with_its_settings_and_each_domain_with_its_switch(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('searchSections')
            ->reloadOnly('searchSections', fn (AssertableInertia $reload) => $reload
                ->where('searchSections.0.title', SettingGroup::System->label())
                ->where('searchSections.0.groupLabel', __('core.pages.settings.search.journal_label'))
                ->where('searchSections.0.href', route('settings'))
                ->missing('searchSections.0.domainSwitch')
                ->where('searchSections.0.settings.0.key', InstallationName::SETTING)
                ->where('searchSections.0.settings.1.key', UpdateFolder::AUTOMATIC)
                ->where('searchSections', self::holdsAgentsSection(...))));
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
     * Whether the section holds settings, every one of them a system setting.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlySystem(Collection $settings): bool
    {
        return $settings->pluck('group')->unique()->values()->all() === [SettingGroup::System->value];
    }

    /**
     * Whether the sections hold the Agents domain with its switch and its settings.
     *
     * @param  Collection<int, array<string, mixed>>  $sections
     * @return bool
     */
    private static function holdsAgentsSection(Collection $sections): bool
    {
        $title = __('agents.domain.title');
        $section = $sections->firstWhere('title', $title);
        $isDomain = $section['groupLabel'] === __('core.pages.settings.search.domain_label');

        return $isDomain && $section['domainSwitch']['label'] === $title && $section['settings'] !== [];
    }
}
