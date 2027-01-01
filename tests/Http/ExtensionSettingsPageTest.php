<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Events\ExtensionDataChanged;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use App\Engine\Extensions\Models\Extension;
use App\Http\Live\LiveGroup;
use App\Http\Pages\Settings\ExtensionSettingsPage;
use Domain\Memory\MemoryDomain;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\SwitchesPages;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionSettingsPage::class)]
final class ExtensionSettingsPageTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsExtensions;
    use SwitchesPages;
    use WritesUpdaterReports;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_it_shows_the_extension_under_its_name(): void
    {
        $this->actingOwner();

        $this->keptVersion('box-labels');

        $extension = Extension::query()->sole();

        $this->get(route('settings.extensions.show', ['extension' => $extension->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/Index')
                ->where('section.title', 'Box Labels')
                ->where('section.back.href', route('settings.extensions'))
                ->etc());
    }

    public function test_it_shows_the_version_that_runs_and_its_details(): void
    {
        $this->actingOwner();

        $facts = ExtensionFacts::from([
            'tools' => ['boxes_label', 'boxes_count'],
            'tables' => ['box_labels'],
        ]);
        $version = $this->keptVersion('box-labels', $facts);

        $this->installsList(['box-labels' => $version]);

        $this->get(route('settings.extensions.show', ['extension' => $version->extensionId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('sectionComponent.path', 'pages/settings/partials/ExtensionDetail')
                ->where('detail.frame.version', '1.0.0')
                ->where('detail.frame.details', fn ($rows) => collect($rows)->pluck('value')
                    ->contains('Label boxes, Count boxes'))
                ->where('detail.dataLine', __('core.pages.settings.extensions.data_none'))
                ->etc());
    }

    public function test_an_installed_extension_offers_to_uninstall_it(): void
    {
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')]);

        $extension = Extension::query()->sole();

        $this->get(route('settings.extensions.show', ['extension' => $extension->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('detail.actions.buttons', 1)
                ->has('detail.actions.forms', 1)
                ->where('detail.isInstalled', true)
                ->where('section.isHeadless', true)
                ->etc());
    }

    public function test_a_newer_version_shows_with_the_press_that_updates(): void
    {
        config(['journal.updates.host_updater' => true]);
        $extension = $this->installedBoxLabels();
        $this->dispatch(new KeepExtensionTablesCommand($extension->versions()->sole()->id, []));
        $this->dispatch(new NoteNewestVersionCommand($extension->id, str_repeat('b', 40), 'v1.2.0'));

        $newer = __('core.pages.settings.extensions.new_version', ['version' => 'v1.2.0']);

        $this->openExtension($extension, fn (AssertableInertia $page) => $page
            ->where('detail.newLine', $newer)
            ->where('detail.update.label', __('core.pages.settings.extensions.update'))
            ->where('detail.lookNow.label', __('core.pages.settings.extensions.look_now'))
            ->etc());
    }

    public function test_an_installed_one_whose_facts_are_not_saved_yet_says_so(): void
    {
        $this->openExtension($this->installedBoxLabels(), fn (AssertableInertia $page) => $page
            ->where('detail.notice', __('core.pages.settings.extensions.status.unsaved'))
            ->etc());
    }

    public function test_it_reads_again_for_its_own_extension_and_never_for_a_lookup_or_another_one(): void
    {
        $extension = $this->installedBoxLabels();

        $response = $this->get(route('settings.extensions.show', ['extension' => $extension->id]));
        $listened = json_encode($response->viewData('page')['liveProps']['detail'], JSON_THROW_ON_ERROR);

        $hears = static fn (object $event): bool => array_any(
            LiveGroup::broadcastNamesOf($event),
            static fn (string $name): bool => str_contains($listened, '".'.$name.'"'),
        );

        $this->assertTrue($hears(new ExtensionDataChanged($extension->id)));
        $this->assertFalse($hears(new ExtensionDataChanged('01hzzzzzzzzzzzzzzzzzzzzzzz')));
        $this->assertFalse($hears(new ExtensionFetchChanged('01hzzzzzzzzzzzzzzzzzzzzzzz')));
    }

    public function test_one_with_a_setup_offers_to_go_through_it_again(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('test-extension');

        $this->installsList(['test-extension' => $version], domains: ['test-extension' => TestExtensionDomain::class]);

        $this->get(route('settings.extensions.show', ['extension' => $version->extensionId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('detail.setup.href', route('test-notes.setup.writing'))
                ->etc());
    }

    public function test_one_that_is_not_an_owner_finds_no_page(): void
    {
        $this->keptVersion('box-labels');
        $this->actor();
        $this->withExceptionHandling();

        $extension = Extension::query()->sole();

        $this->get(route('settings.extensions.show', ['extension' => $extension->id]))->assertNotFound();
    }

    public function test_the_answer_to_the_switch_shows_it_as_it_is_now_before_any_reload(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->installsList(['box-labels' => $version], domains: ['box-labels' => MemoryDomain::class]);

        $shown = $this->openWhole(route('settings.extensions.show', ['extension' => $version->extensionId]));

        $off = $this->press($shown, 'post', data_get($shown, 'props.detail.switch.action.href'));
        $on = $this->press($shown, 'post', data_get($off->json(), 'props.detail.switch.action.href'));

        $this->assertFalse($off->json('props.detail.switch.isOn'));
        $this->assertTrue($on->json('props.detail.switch.isOn'));
        $this->assertArrayHasKey('navigation', $off->json('liveProps'));
    }

    public function test_an_uninstall_shows_from_the_request_on_with_its_steps_and_nothing_to_press_twice(): void
    {
        $extension = $this->installedBoxLabels();

        $this->dispatch(new UninstallExtensionCommand($extension->id, true, true));

        $this->openExtension($extension, fn (AssertableInertia $page) => $page
            ->has('detail.run.steps', 5)
            ->where('detail.run.steps.0.state', 'waiting')
            ->where('detail.run.isFailed', false)
            ->has('detail.run.stop')
            ->where('detail.switch', null)
            ->has('detail.actions.buttons', 0)
            ->etc());
    }

    public function test_a_running_uninstall_marks_its_step_and_cannot_be_stopped_once_it_switches_over(): void
    {
        $extension = $this->installedBoxLabels();

        $this->writeRemovalRun($extension, 'uninstall-keep', 'running', 'switch');

        $this->openExtension($extension, fn (AssertableInertia $page) => $page
            ->has('detail.run.steps', 3)
            ->where('detail.run.steps.1.state', 'done')
            ->where('detail.run.steps.2.state', 'now')
            ->where('detail.run.stop', null)
            ->etc());
    }

    public function test_a_failed_uninstall_shows_what_is_back_and_try_again(): void
    {
        $extension = $this->installedBoxLabels();

        $this->writeRemovalRun($extension, 'uninstall-keep', 'failed', 'build', "reason=build\nback=yes\n");

        $this->openExtension($extension, fn (AssertableInertia $page) => $page
            ->where('detail.run.isFailed', true)
            ->where('detail.run.line', __('core.pages.settings.extensions.run.back'))
            ->has('detail.run.retry')
            ->has('detail.actions.forms', 1)
            ->etc());
    }

    public function test_once_it_and_its_data_are_gone_the_page_says_so_and_names_the_list(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->installsList([]);

        $extension = Extension::query()->sole();

        $this->writeRemovalRun($extension, 'uninstall-delete', 'succeeded', 'tables');

        $this->openExtension($extension, fn (AssertableInertia $page) => $page
            ->where('detail.run', null)
            ->where('detail.listHref', route('settings.extensions', [], false))
            ->has('detail.goneNotice')
            ->etc());
    }

    /**
     * @return Extension
     */
    private function installedBoxLabels(): Extension
    {
        $this->reportFolder();
        $this->actingOwner();
        $this->installsList(['box-labels' => $this->keptVersion('box-labels')]);

        return Extension::query()->sole();
    }

    /**
     * @param  Extension  $extension
     * @param  string  $change
     * @param  string  $result
     * @param  string  $step
     * @param  string  $more
     * @return void
     */
    private function writeRemovalRun(
        Extension $extension,
        string $change,
        string $result,
        string $step,
        string $more = '',
    ): void {
        $id = Str::lower($extension->id);
        $running = $result === 'running' ? 'yes' : 'no';
        $now = time();

        $this->writeReport(
            'status',
            "change={$change}\nid={$id}\nrunning={$running}\nresult={$result}\nstep={$step}\nbeat={$now}\n"
                ."started={$now}\n{$more}",
        );
    }

    /**
     * @param  Extension  $extension
     * @param  callable  $assert
     * @return void
     */
    private function openExtension(Extension $extension, callable $assert): void
    {
        $this->get(route('settings.extensions.show', ['extension' => $extension->id]))->assertInertia($assert);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
