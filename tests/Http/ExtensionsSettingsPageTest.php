<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Settings\ExtensionsSettingsPage;
use Domain\Memory\MemoryDomain;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(ExtensionsSettingsPage::class)]
final class ExtensionsSettingsPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsExtensions;
    use SwitchesPages;
    use SwitchesPages;

    /**
     * The most queries the page runs, however many extensions there are.
     */
    private const int MOST_QUERIES = 20;

    public function test_it_lists_what_is_installed_and_leaves_out_what_was_only_looked_at(): void
    {
        $this->actingOwner();

        $installed = $this->keptVersion('box-labels');

        $this->keptVersion('old-plan');

        $this->installsList(['box-labels' => $installed]);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Extensions->value)
            ->where('sectionComponent.path', 'pages/settings/partials/ExtensionList')
            ->has('extensions.installed', 1)
            ->where('extensions.installed.0.name', 'Box Labels')
            ->has('extensions.kept', 0)
            ->where('extensions.fetch', null)
            ->etc());
    }

    public function test_an_installed_extension_has_a_switch_that_says_what_stops(): void
    {
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => MemoryDomain::class,
        ]);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.installed.0.switch.isOn', true)
            ->has('extensions.installed.0.switch.stoppingLines', 1)
            ->where('extensions.installed.0.menu.mark', 'extension/'.Extension::query()->sole()->id)
            ->has('extensions.installed.0.actions.buttons', 0)
            ->etc());
    }

    public function test_a_look_that_found_nothing_says_so(): void
    {
        $owner = $this->actingOwner();
        $link = RepositoryLink::read('wren/ticket-board')->get();

        $this->app->make(ExtensionFetchNotes::class)->missing($owner->actorId(), $link);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.fetch.state', 'missing')
            ->has('extensions.fetch.accounts', 0)
            ->etc());
    }

    public function test_the_answer_to_a_second_look_at_a_link_says_it_is_being_looked_at(): void
    {
        $owner = $this->actingOwner();
        $link = RepositoryLink::read('wren/ticket-board')->get();
        $notes = $this->app->make(ExtensionFetchNotes::class);

        $notes->found($owner->actorId(), $link, '01hzzzzzzzzzzzzzzzzzzzzzzz', new Some('first'));

        Queue::fake();

        $shown = $this->openWhole(route('settings.extensions', absolute: false));

        $this->app->forgetScopedInstances();

        $values = [
            'link' => 'wren/ticket-board',
            'asked' => 'second',
        ];

        $fetch = $this->press($shown, 'post', $shown['props']['extensions']['fetchUrl'], $values)
            ->assertOk()
            ->json('props.extensions.fetch');

        $this->assertSame(['looking', 'second', null], [$fetch['state'], $fetch['asked'], $fetch['href']]);

        $notes->found($owner->actorId(), $link, '01hzzzzzzzzzzzzzzzzzzzzzzz', new Some('first'));

        $this->assertSame('second', $notes->of($owner->actorId())->get()->asked->get());
        $this->assertSame('looking', $notes->of($owner->actorId())->get()->state->value);
    }

    public function test_one_that_is_not_an_owner_finds_no_page(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.extensions'))->assertNotFound();
    }

    public function test_the_same_number_of_queries_read_one_extension_and_ten(): void
    {
        $this->actingOwner();

        $this->installsList(['ext-0' => $this->keptVersion('ext-0')]);
        $this->get(route('settings.extensions'))->assertOk();

        $one = $this->questionsOf(fn () => $this->get(route('settings.extensions'))->assertOk());

        foreach (range(1, 9) as $number) {
            $this->keptVersion("ext-{$number}");
        }

        $ten = $this->questionsOf(fn () => $this->get(route('settings.extensions'))->assertOk());

        $this->assertCount(count($one), $ten);
        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($ten));
    }

    public function test_the_answer_to_the_switch_shows_it_as_it_is_now_before_any_reload(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->installsList(['box-labels' => $version], domains: ['box-labels' => MemoryDomain::class]);

        $shown = $this->openWhole(route('settings.extensions'));

        $off = $this->press($shown, 'post', data_get($shown, 'props.extensions.installed.0.switch.action.href'));
        $on = $this->press($shown, 'post', data_get($off->json(), 'props.extensions.installed.0.switch.action.href'));

        $this->assertFalse($off->json('props.extensions.installed.0.switch.isOn'));
        $this->assertTrue($on->json('props.extensions.installed.0.switch.isOn'));
        $this->assertArrayHasKey('navigation', $off->json('liveProps'));
    }

    public function test_a_row_that_is_being_uninstalled_has_no_switch_and_no_menu(): void
    {
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => MemoryDomain::class,
        ]);

        $extension = Extension::query()->sole();

        config(['journal.updates.folder' => sys_get_temp_dir().'/journal-removal-'.$extension->id]);

        $this->dispatch(new UninstallExtensionCommand($extension->id, false, true));

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.installed.0.line', __('core.pages.settings.extensions.status.uninstalling'))
            ->where('extensions.installed.0.switch', null)
            ->where('extensions.installed.0.menu', null)
            ->etc());
    }
}
