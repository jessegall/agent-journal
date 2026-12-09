<?php

declare(strict_types=1);

namespace Tests\Routes;

use App\Http\Pages\Home\HomePage;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Setups\Data\SetupEntryData;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Notifications\EveryRunTargetVisible;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The entry test of GET home: the owner reaches it, Home with no domain to open shows its own page, and the page is
 * kept encrypted in the browser's history.
 */
#[TestsRoute('GET', 'home')]
final class HomeControllerHomeGetTest extends GuardedRouteEntryTestCase
{
    public function test_home_shows_the_overview_with_the_week_figures_and_nothing_waiting(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(HomePage::COMPONENT)
                ->where('needs', [])
                ->where('figures.0.value', '0')
                ->has('headline')
                ->has('date')
                ->where('unread', null),
        );
    }

    public function test_a_selected_panel_leaves_unrelated_shared_values_out(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page->hasAll(['projects', 'drivers', 'navigation', 'notificationHead'])
                ->reloadOnly('projects', fn (AssertableInertia $partial) => $partial
                    ->where('viewer.type', 'owner')
                    ->where('selectedProject', null)
                    ->has('notificationHead.unread')
                    ->missingAll(['drivers', 'navigation', 'installation', 'shell'])
                    ->etc())
                ->etc(),
        );
    }

    public function test_the_owners_page_is_kept_encrypted_in_the_history(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $this->assertArrayHasKey('encryptHistory', $page->toArray()),
        );
    }

    public function test_every_visit_carries_the_exact_notification_head_of_the_owner(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 2);

        $this->actingAs($journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('notificationHead.unread', 2)
                ->has('notificationHead.items', 2)
                ->has('notificationHead.changesCursor')
                ->reloadOnly('projects', fn (AssertableInertia $partial) => $partial
                    ->where('notificationHead.unread', 2)
                    ->has('notificationHead.items', 2)
                    ->etc())
                ->etc(),
        );
    }

    public function test_the_owner_reads_an_older_history_page_and_the_changes_after_its_head(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 25);
        $head = $this->headOf($journal);
        $older = ['notificationPage' => $head['nextCursor']];

        $this->actingAs($journal->ownerUser())->get(route('home', $older))->assertInertia(
            fn (AssertableInertia $page) => $page->missing('notificationReceipts')
                ->reloadOnly('notificationReceipts', fn (AssertableInertia $history) => $history
                    ->has('notificationReceipts.items', 5)
                    ->missing('notificationChanges')
                    ->etc())
                ->etc(),
        );
        $since = ['since' => $head['changesCursor']];
        $this->actingAs($journal->ownerUser())->get(route('home', $since))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('notificationChanges', fn (AssertableInertia $replay) => $replay
                    ->where('notificationChanges.isReset', false)
                    ->missing('notificationReceipts')
                    ->etc())
                ->etc(),
        );
    }

    public function test_a_foreign_or_malformed_cursor_reads_as_a_reset_without_scroll_metadata(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 1);
        $cursors = ['notificationPage' => 'not-a-cursor', 'since' => 'not-a-cursor'];

        $response = $this->actingAs($journal->ownerUser())->get(route('home', $cursors));

        $response->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('notificationReceipts', fn (AssertableInertia $history) => $history
                    ->where('notificationReceipts', ['isReset' => true])
                    ->etc())
                ->reloadOnly('notificationChanges', fn (AssertableInertia $replay) => $replay
                    ->where('notificationChanges', ['isReset' => true])
                    ->etc())
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->setupsSetAside();

        return RouteCall::as(Caller::User)
            ->expects(EnterSetupsCommand::class)
            ->reply(EnterSetupsCommand::class, new SetupEntryData([]));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    /**
     * The owner's notification head as the home page sends it.
     *
     * @return array<string, mixed>
     */
    private function headOf(TestJournal $journal): array
    {
        $page = $this->actingAs($journal->ownerUser())->get(route('home'))->viewData('page');

        return $page['props']['notificationHead'];
    }
}
