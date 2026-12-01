<?php

declare(strict_types=1);

namespace Tests\Reads;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Bus\Contracts\CommandRefusal;
use App\Events\Web\InboxAccessEnded;
use App\Events\Web\PageChanged;
use App\Events\Web\ProtectedViewInvalidated;
use App\Support\InstalledVersion;
use App\Support\NavigationReader;
use App\Web\Data\AppContextData;
use App\Web\UserChannel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\SupportsLiveUpdates;
use Mockery;
use Spatie\LaravelData\Data;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjects;
use Tests\TestCase;

/**
 * The app context each viewer gets: a guest the installation's name and version, the owner its Problems, the navigation
 * and its counts deferred, an inbox member the navigation alone, every signed-in viewer the look of each driver
 * family, and the refusal code of the last form once.
 */
#[TestsRead(AppContextData::class)]
final class AppContextTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_guest_sees_the_installation_and_is_named_by_type_alone(): void
    {
        $this->journal->asGuest();

        $props = $this->props();

        $this->assertSame('guest', $this->resolved($props['viewer'])['type']);
        $this->assertSame(['type', 'canShare'], array_keys($this->resolved($props['viewer'])));
        $this->assertFalse($this->resolved($props['viewer'])['canShare']);
        $this->assertSame(
            $this->app->make(InstalledVersion::class)->label(),
            $this->resolved($props['installation'])['version'],
        );
        $this->assertSame(['name', 'version', 'canRunOnMachine'], array_keys($this->resolved($props['installation'])));
        $this->assertArrayNotHasKey('navigation', $props);
        $this->assertArrayNotHasKey('navigationCounts', $props);
    }

    public function test_the_owner_sees_the_navigation_and_its_counts_deferred(): void
    {
        $this->journal->owner();

        $props = $this->props();
        $viewer = $this->resolved($props['viewer']);

        $this->assertInstanceOf(AlwaysProp::class, $props['viewer']);
        $this->assertSame('owner', $viewer['type']);
        $this->assertSame($this->journal->ownerUser()->id, $viewer['id']);
        $this->assertInstanceOf(LiveProp::class, $props['navigation']);
        $this->assertInstanceOf(DeferProp::class, $props['navigationCounts']);
        $this->assertSame('navigation-counts', $props['navigationCounts']->group());
    }

    public function test_the_owner_can_open_pages_before_profiles_are_installed(): void
    {
        $this->journal->owner();

        $this->assertSame([], $this->resolvedList($this->props()['startAccounts']));
    }

    public function test_the_owners_navigation_names_only_the_groups_its_items_sit_in(): void
    {
        $this->journal->owner();

        $groups = $this->app->make(NavigationReader::class)->tree($this->request())->toArray()['groups'];

        $this->assertNotContains('', array_column($groups, 'key'));
    }

    public function test_the_owners_navigation_and_counts_are_read_again_on_the_page_events(): void
    {
        $this->journal->owner();
        $listeners = $this->pageChangeListeners((string) $this->journal->ownerUser()->id);

        $props = $this->props();

        $this->assertSame($listeners, $props['navigation']->liveListeners());
        $this->assertSame($listeners, $props['navigationCounts']->liveListeners());
    }

    public function test_an_inbox_members_navigation_is_read_again_on_its_own_channel(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAsInboxMember('Sam');

        $navigation = $this->props()['navigation'];

        $this->assertInstanceOf(LiveProp::class, $navigation);
        $this->assertSame(
            $this->pageChangeListeners((string) $this->journal->userCalled('Sam')->id),
            $navigation->liveListeners(),
        );
    }

    public function test_a_guest_gets_no_live_prop(): void
    {
        $this->journal->asGuest();

        $live = array_filter(
            $this->props(),
            fn (mixed $prop) => $prop instanceof SupportsLiveUpdates && $prop->isLive(),
        );

        $this->assertSame([], $live);
    }

    public function test_an_inbox_member_sees_no_counts(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAsInboxMember('Sam');

        $props = $this->props();

        $this->assertSame('inbox-member', $this->resolved($props['viewer'])['type']);
        $this->assertSame(['name', 'version', 'canRunOnMachine'], array_keys($this->resolved($props['installation'])));
        $this->assertInstanceOf(LiveProp::class, $props['navigation']);
        $this->assertArrayNotHasKey('navigationCounts', $props);
    }

    public function test_the_owner_gets_the_problem_summary_live_and_the_rest_only_when_asked(): void
    {
        $this->journal->owner();

        $props = $this->props();

        $this->assertInstanceOf(LiveProp::class, $props['problemSummary']);
        $this->assertSame($this->journal->ownerUser()->id, $this->resolved($props['problemSummary'])['ownerId']);

        foreach (['problemConsole', 'problemHelp', 'problemHistory', 'problemTransitions'] as $name) {
            $this->assertInstanceOf(OptionalProp::class, $props[$name]);
        }
    }

    public function test_an_inbox_member_a_guest_and_another_user_get_no_problem_prop(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->user('Kim');
        $names = ['problemSummary', 'problemConsole', 'problemHelp', 'problemHistory', 'problemTransitions'];

        $this->journal->actAsInboxMember('Sam');
        $member = array_intersect_key($this->props(), array_flip($names));
        $this->journal->asGuest();
        $guest = array_intersect_key($this->props(), array_flip($names));
        $this->journal->actAs('Kim');
        $other = array_intersect_key($this->props(), array_flip($names));

        $this->assertSame([[], [], []], [$member, $guest, $other]);
    }

    public function test_the_owner_gets_the_start_locations_only_when_a_reload_asks_scoped_to_its_search(): void
    {
        TestProjects::local();
        $this->journal->owner()->inAllProjects();

        $prop = $this->props()['startLocations'];
        $request = $this->request(['locationQuery' => 'journal', 'locationCursor' => 'a cursor of another search']);
        $page = $this->propsFor($request)['startLocations']();
        $missed = $this->propsFor($this->request(['locationQuery' => 'no such place']))['startLocations']();

        $this->assertInstanceOf(OptionalProp::class, $prop);
        $this->assertSame(
            [['Journal'], null, []],
            [
                array_map(fn ($location) => $location->label, $page->locations),
                $page->nextCursor,
                $missed->locations,
            ],
        );
    }

    public function test_an_inbox_member_and_a_guest_get_no_start_locations(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam');

        $this->journal->actAsInboxMember('Sam');
        $member = array_key_exists('startLocations', $this->props());
        $this->journal->asGuest();
        $guest = array_key_exists('startLocations', $this->props());

        $this->assertSame([false, false], [$member, $guest]);
    }

    public function test_the_owner_sees_how_every_registered_driver_family_is_shown(): void
    {
        $this->journal->owner();

        $drivers = $this->resolvedList($this->props()['drivers']);

        $this->assertSame(['claude-code', 'codex'], array_column($drivers, 'family'));
        $this->assertSame([
            'family' => 'claude-code',
            'label' => 'Claude Code',
            'aliases' => ['claude', 'claude-code-headless'],
            'markUrl' => '/images/drivers/claude-code.svg',
            'markTone' => 'own',
            'signInCode' => 'paste-back',
            'models' => ['haiku', 'sonnet', 'opus', 'fable'],
            'efforts' => ['low', 'medium', 'high'],
            'defaultEffort' => 'medium',
        ], $drivers[0]);
        $this->assertSame(['current-color', 'outgoing'], [$drivers[1]['markTone'], $drivers[1]['signInCode']]);
        $this->assertFileExists(public_path('images/drivers/claude-code.svg'));
        $this->assertFileExists(public_path('images/drivers/codex.svg'));
    }

    public function test_a_guest_and_an_empty_catalogue_get_no_driver_looks(): void
    {
        $this->journal->asGuest();

        $this->assertSame([], $this->resolvedList($this->props()['drivers']));

        $this->journal->owner();
        $catalogue = Mockery::mock(DriverCatalogue::class);
        $catalogue->allows('families')->andReturn([]);
        $this->app->instance(DriverCatalogue::class, $catalogue);

        $this->assertSame([], $this->resolvedList($this->props()['drivers']));
    }

    public function test_the_refusal_code_of_the_last_form_is_shown_on_the_next_page_alone(): void
    {
        $this->journal->owner();
        $session = $this->sessionStore();
        $session->flash(CommandRefusal::CODE_FLASH_KEY, 'quota-reached');

        $this->assertSame('quota-reached', $this->props()['refusalCode']);

        $session->ageFlashData();
        $session->ageFlashData();

        $this->assertArrayNotHasKey('refusalCode', $this->props());
    }

    public function test_two_viewers_one_after_the_other_in_one_worker_each_see_their_own(): void
    {
        // The request scope starts when the owner acts; the context is then read for both viewers in turn.
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam');

        $ownerProps = $this->props();
        $this->journal->actAsInboxMember('Sam');
        $memberProps = $this->props();

        $this->assertSame('owner', $this->resolved($ownerProps['viewer'])['type']);
        $this->assertSame('inbox-member', $this->resolved($memberProps['viewer'])['type']);
        $this->assertSame($this->journal->userCalled('Sam')->id, $this->resolved($memberProps['viewer'])['id']);
    }

    public function test_the_installation_is_read_only_when_its_prop_is_resolved(): void
    {
        $this->journal->owner();

        $props = $this->props();

        $this->assertFalse(Cache::has(InstalledVersion::CACHE_KEY));
        $this->assertInstanceOf(OnceProp::class, $props['installation']);
        $this->resolved($props['installation']);
        $this->assertTrue(Cache::has(InstalledVersion::CACHE_KEY));
    }

    /**
     * The listeners a prop gets that is read again when the user's page changes.
     *
     * @return list<array{channel: array{name: string, type: string}, events: list<string>}>
     */
    private function pageChangeListeners(string $userId): array
    {
        return [[
            'channel' => ['name' => UserChannel::nameFor($userId), 'type' => 'private'],
            'events' => [PageChanged::NAME, InboxAccessEnded::NAME, ProtectedViewInvalidated::NAME],
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    private function props(): array
    {
        return $this->propsFor($this->request());
    }

    /**
     * The context's props as the Inertia middleware shares them for this request.
     *
     * @return array<string, mixed>
     */
    private function propsFor(Request $request): array
    {
        return AppContextData::from(['request' => $request])->toArray();
    }

    /**
     * @param  array<string, string>  $query
     */
    private function request(array $query = []): Request
    {
        $request = Request::create('/', 'GET', $query);
        $request->setLaravelSession($this->sessionStore());

        return $request;
    }

    private function sessionStore(): Store
    {
        return $this->app->make('session.store');
    }

    /**
     * The list a closure prop sends, each Data as its array.
     *
     * @return list<array<string, mixed>>
     */
    private function resolvedList(mixed $prop): array
    {
        $this->assertInstanceOf(OnceProp::class, $prop);

        return array_map(fn (Data $item) => $item->toArray(), $prop());
    }

    /**
     * The value Inertia sends for a prop: an always, once or live prop or a closure is called, and a Data becomes its
     * array.
     *
     * @return array<string, mixed>
     */
    private function resolved(mixed $prop): array
    {
        $isCalled = $prop instanceof AlwaysProp || $prop instanceof OnceProp || $prop instanceof LiveProp
            || $prop instanceof Closure;
        $value = $isCalled ? $prop() : $prop;

        return $value->toArray();
    }
}
