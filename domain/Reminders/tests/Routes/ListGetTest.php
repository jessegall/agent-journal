<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Routes;

use App\Http\Middleware\Web\HandleInertiaRequests;
use App\Web\Creation\WindowFactory;
use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Http\Controllers\RemindersController;
use Domain\Reminders\Http\Windows\RemindersWindow;
use Domain\Reminders\Http\Windows\RemindersWindowBuilder;
use Domain\Reminders\RemindersDomain;
use Domain\Reminders\Tests\Fixtures\ReminderFixtures;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens their reminders: the page sends one page of them, and the Home pane links to the full page.
 */
#[TestsRoute('GET', 'reminders.list')]
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_pane_builds_compact_rows_and_a_full_link(): void
    {
        $this->journal->owner();
        $factory = new WindowFactory($this->app);
        $factory->register(RemindersWindow::class, RemindersWindowBuilder::class);

        $pane = $factory->create(RemindersWindow::class, Request::create('/?page=2'))->props;

        $this->assertSame([], $pane->items);
        $this->assertSame('/reminders?page=2', $pane->fullUrl);
    }

    public function test_the_page_sends_the_owners_reminders_on_the_page_asked_for(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(ReminderFixtures::class)
            ->reminder('Standup', 'Owner', CarbonImmutable::parse('2026-12-01 09:00'));

        $this->actingAs($journal->ownerUser())->get(route('reminders.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RemindersController::PAGE)
                ->where('reminders.page', 1)
                ->where('reminders.lastPage', 1)
                ->where('reminders.cards.0.title', 'Standup')
                ->where('reminders.cards.0.status', ReminderStatus::Open->value),
        );
    }

    public function test_home_still_offers_the_reminders_window_of_the_controller_page(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(ReminderFixtures::class)
            ->reminder('Standup', 'Owner', CarbonImmutable::parse('2026-12-01 09:00'));
        $uri = route('home', [], false);
        $version = $this->app->make(HandleInertiaRequests::class)->version(Request::create($uri));

        $this->actingAs($journal->ownerUser())->get($uri, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => 'layout/DeclaredLayout',
            'X-Inertia-Partial-Data' => 'window_reminders_list',
        ])->assertOk()
            ->assertJsonPath('props.window_reminders_list.data.props.items.0.label', 'Standup')
            ->assertJsonPath('props.window_reminders_list.data.props.fullUrl', '/reminders?page=1');
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RemindersDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
