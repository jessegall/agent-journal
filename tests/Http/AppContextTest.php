<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\AppContext\AppContextData;
use App\Http\Live\LiveGroup;
use App\Models\User;
use Illuminate\Routing\UrlGenerator;
use Inertia\Testing\AssertableInertia;
use Mockery;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\RecordsHealth;

#[TestSubject(AppContextData::class)]
final class AppContextTest extends TestDomainTestCase
{
    use RecordsHealth;

    public function test_a_signed_in_page_receives_the_whole_app_context(): void
    {
        $user = $this->user();
        $generator = $this->app->make(UrlGenerator::class);
        $urls = Mockery::mock($generator);
        $urls->shouldReceive('route')->andReturnUsing($generator->route(...))->byDefault();
        $urls->shouldReceive('route')->with('help', [], false)->once()->andReturn('/help');
        $this->app->instance(UrlGenerator::class, $urls);

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('installation.name')
            ->where('installation.versionLabel', __('core.app_context.installation.version_label', ['version' => '6']))
            ->where('viewer.name', 'Ada')
            ->where('shell.journalMenu.key', 'journal')
            ->where('shell.journalMenu.groups.0.items.0.action.page.href', route('settings', absolute: false))
            ->where('shell.journalMenu.groups.1.items.0.items.0.action.scheme', 'system')
            ->where('shell.journalMenu.groups.1.items.0.items.2.action.scheme', 'dark')
            ->where('shell.journalMenu.groups.1.items.1.action.type', 'full-screen')
            ->where('shell.journalMenu.groups.1.items.2.action.type', 'keyboard-help')
            ->where('shell.journalMenu.groups.2.items.0.action.page.method', 'post')
            ->where('shell.journalMenu.groups.2.items.0.action.page.href', route('logout', absolute: false))
            ->has('navigation.items')
            ->where('navigationCurrent.0', 'settings'));
    }

    public function test_only_help_stands_at_the_bottom_of_the_sidebar(): void
    {
        $user = $this->user();

        $items = $this->actingAs($user)->get('/settings')->inertiaProps('navigation.items');
        $atBottom = array_filter($items, static fn (array $item): bool => $item['isAtBottom'] && $item['isInSidebar']);

        $this->assertSame([route('help', absolute: false)], array_column($atBottom, 'url'));
    }

    public function test_a_partial_reload_of_another_prop_leaves_the_navigation_out(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('system', fn (AssertableInertia $reload) => $reload->has('system')->missing('navigation')));
    }

    public function test_a_page_below_an_item_keeps_that_item_current(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigationCurrent.0', 'settings'));
    }

    public function test_every_page_shows_the_version_and_a_working_update_and_reads_them_again_on_each_report(): void
    {
        $this->writeStatus('installed=1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'."\nrunning=yes\nbeat=".time());

        $user = $this->user();
        $response = $this->actingAs($user)->get('/settings');

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('system.version', '1111111')
            ->where('system.isUpdating', true)
            ->where('updateBar.status', UpdateBarStatus::Working->value)
            ->etc());

        $page = $response->viewData('page');
        $group = '.'.LiveGroup::nameOf(UpdateEvent::class);
        $systemListeners = json_encode($page['liveProps']['system'], JSON_THROW_ON_ERROR);
        $barListeners = json_encode($page['liveProps']['updateBar'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString($group, $systemListeners);
        $this->assertStringContainsString($group, $barListeners);
    }

    public function test_an_update_of_an_updater_that_writes_no_heartbeat_shows_as_working(): void
    {
        $this->writeStatus("running=yes\nresult=running\nstep=build");

        $user = $this->user();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('system.isUpdating', true)
            ->where('updateBar.status', UpdateBarStatus::Working->value)
            ->etc());
    }

    public function test_an_update_whose_updater_went_silent_keeps_its_bar_and_counts_as_not_working(): void
    {
        $this->writeStatus("running=yes\nbeat=".(time() - 120));

        $user = $this->user();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('system.version', __('core.engine.updates.commit_formatter.unknown_commit'))
            ->where('system.isUpdating', false)
            ->where('updateBar.status', UpdateBarStatus::Working->value)
            ->etc());
    }

    public function test_only_an_owner_receives_the_alerts_on_the_health_of_the_journal(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('health', null)
            ->etc());

        $this->makeOwner($user);

        $this->showAlert(HealthMeasure::Queue);

        $this->actingAs($user->fresh())->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('health.alerts', 1)
            ->where('health.alerts.0.title', HealthMeasure::Queue->alertTitle())
            ->where('health.href', route('settings.health', absolute: false))
            ->where('health.hasBar', false)
            ->etc());

        $this->dispatch(new UpdateSettingCommand(HealthAlert::SHOWN_ABOVE_PAGES, true));

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('health.hasBar', true)
            ->etc());
    }

    /**
     * A saved user named Ada.
     */
    private function user(): User
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }

    /**
     * Writes the status file the host updater writes, in a folder of the test's own.
     */
    private function writeStatus(string $status): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir("{$folder}/reports", 0777, true);

        file_put_contents("{$folder}/reports/status", $status."\n");
    }
}
