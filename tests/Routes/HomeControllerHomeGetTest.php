<?php

declare(strict_types=1);

namespace Tests\Routes;

use App\Http\Pages\Home\HomePage;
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
            fn (AssertableInertia $page) => $page->hasAll(['projects', 'drivers', 'navigation', 'notifications'])
                ->reloadOnly('projects', fn (AssertableInertia $partial) => $partial
                    ->where('viewer.type', 'owner')
                    ->where('selectedProject', null)
                    ->missingAll(['drivers', 'navigation', 'notifications', 'installation', 'shell'])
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

    public function test_a_panel_read_only_sends_its_selected_panel(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();
        $token = '8d467cee-a99b-4bb5-8dae-0315750cb158';
        $panelValue = 'notificationPage.'.$token;

        $this->actingAs($journal->ownerUser())
            ->get(route('home', ['panelRead' => $token]))
            ->assertInertia(fn (AssertableInertia $page) => $page->missing($panelValue)
                ->reloadOnly($panelValue, fn (AssertableInertia $partial) => $partial->where($panelValue.'.status', 'ok')
                    ->missing('headline')
                    ->missing('notificationChanges')
                    ->etc())
                ->etc());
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
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
