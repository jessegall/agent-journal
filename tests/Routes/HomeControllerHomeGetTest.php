<?php

declare(strict_types=1);

namespace Tests\Routes;

use App\Http\Controllers\Home\HomeController;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Setups\Data\SetupEntryData;
use Inertia\Testing\AssertableInertia;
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
                ->component(HomeController::PAGE)
                ->where('needs', [])
                ->where('figures.0.value', '0')
                ->has('headline')
                ->has('date')
                ->missing('unread'),
        );
    }

    public function test_the_owners_page_is_kept_encrypted_in_the_history(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $this->assertArrayHasKey('encryptHistory', $page->toArray()),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->setupsSetAside();

        return RouteCall::as(Caller::User)
            ->expects(EnterSetupsCommand::class)
            ->reply(EnterSetupsCommand::class, new SetupEntryData([]));
    }
}
