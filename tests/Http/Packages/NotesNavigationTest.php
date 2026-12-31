<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationSection;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Enums\Icon;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NoteTitleSource;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

/**
 * An extension decides the order, the groups and the pages of the side navigation, those of other domains too.
 */
#[TestSubject(NotesNavigation::class)]
final class NotesNavigationTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());

        $this->actor();
    }

    public function test_the_page_of_another_domain_it_puts_first_opens_the_journal(): void
    {
        $this->assertSame(['tasks.index', 'test-notes.index'], array_slice($this->shownKeys(), 0, 2));
        $this->get('/')->assertRedirect(route('tasks.index', absolute: false));
    }

    public function test_a_heading_stands_where_it_puts_it_with_its_rows_and_pages_in_the_order_it_names_them(): void
    {
        $places = $this->navigation()['places'];

        $this->assertSame([
            [
                'key' => NoteTitleSource::KEY,
                'group' => NotesNavigation::HEADING,
                'holdsRows' => true,
            ],
            [
                'key' => 'documents.index',
                'group' => NotesNavigation::HEADING,
                'holdsRows' => false,
            ],
        ], array_slice($places, 2, 2));

        $this->assertSame('chats.index', $places[4]['key']);
    }

    public function test_the_pages_it_folds_away_stand_together_at_the_end(): void
    {
        $this->assertSame(['skills.index', 'instructions.index'], array_slice($this->shownKeys(), -2));

        $this->assertSame([
            [
                'key' => NotesNavigation::HEADING,
                'label' => 'Writing',
                'icon' => null,
            ],
            [
                'key' => NotesNavigation::FOLDED,
                'label' => 'More',
                'icon' => Icon::Layers->value,
            ],
        ], $this->navigation()['groups']);
    }

    public function test_a_page_it_hides_leaves_the_sidebar_and_still_opens_at_its_place(): void
    {
        $this->assertNotContains('toolkits.images.index', $this->shownKeys());

        $this->get(route('toolkits.images.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigationCurrent', ['toolkits.images.index'])
            ->etc());

        $this->get(route('skills.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigationCurrent', ['skills.index'])
            ->etc());
    }

    public function test_what_it_does_not_name_keeps_its_place_and_nothing_of_the_journal_is_lost(): void
    {
        $arranged = $this->navigation();

        $this->switchOff();

        $before = $this->navigation();
        $named = [
            'tasks.index',
            'test-notes.index',
            NoteTitleSource::KEY,
            'documents.index',
            'skills.index',
            'instructions.index',
            'toolkits.images.index',
        ];

        $this->assertSame(
            array_values(array_diff(array_column($before['places'], 'key'), $named, ['scripts.index'])),
            array_values(array_diff(array_column($arranged['places'], 'key'), $named)),
        );

        $this->assertEqualsCanonicalizing(
            array_values(array_diff(array_column($before['items'], 'key'), ['scripts.index'])),
            array_values(array_diff(array_column($arranged['items'], 'key'), ['test-notes.index'])),
        );
    }

    public function test_help_settings_and_users_stay_whatever_an_extension_does(): void
    {
        $this->app->instance(NotesNavigation::class, new class implements NavigationExtension
        {
            #[Override]
            public function arrange(Navigation $navigation): Navigation
            {
                return $navigation
                    ->withHeading('everything', 'Everything', 'help', 'settings', 'users.index', 'chats.index')
                    ->hiding('help', 'settings', 'users.index', 'chats.index');
            }
        });

        $this->actingOwner();

        $navigation = $this->navigation();
        $items = array_column($navigation['items'], null, 'key');

        $this->assertNotContains('chats.index', array_column($navigation['places'], 'key'));
        $this->assertTrue($items['help']['isInSidebar'] && $items['help']['isAtBottom']);
        $this->assertSame(['help', 'settings', 'users.index'], array_slice(array_keys($items), -3));
        $this->get('/settings')->assertOk();
    }

    public function test_the_navigation_of_before_is_back_once_the_extension_is_switched_off(): void
    {
        $this->switchOff();

        $navigation = $this->navigation();

        $this->assertSame('chats.index', $navigation['items'][0]['key']);
        $this->assertSame([], $navigation['groups']);
        $this->assertContains('toolkits.images.index', array_column($navigation['places'], 'key'));
        $this->assertSame(
            array_column(NavigationSection::cases(), 'value'),
            array_values(array_unique(array_column($navigation['places'], 'group'))),
        );
    }

    /**
     * Switches the extension off and reads the domains again.
     */
    private function switchOff(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->dispatch(new UpdateDomainSwitchCommand('test-extension', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();
    }

    /**
     * The side navigation of a page.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function navigation(): array
    {
        return $this->get('/settings')->inertiaProps('navigation');
    }

    /**
     * The keys of what shows in the sidebar, in its order.
     *
     * @return list<string>
     */
    private function shownKeys(): array
    {
        return array_column($this->navigation()['places'], 'key');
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
