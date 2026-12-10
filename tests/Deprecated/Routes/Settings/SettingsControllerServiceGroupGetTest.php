<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens one group of services in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.service-group')]
final class SettingsControllerServiceGroupGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_services_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($journal->ownerUser())->get(route('settings.service-group', ['group' => 'agents']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'services')
                ->where('serviceGroup', 'agents')
                ->etc(),
        );
    }

    public function test_switching_to_the_agents_shows_only_their_items(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $listed = (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/containers-list.json'));
        Http::fake(['*' => Http::response($listed)]);

        $this->actingAs($journal->ownerUser())->get(route('settings.service-group', ['group' => 'agents']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('serviceItems.group', 'agents')
                ->where('serviceItems.items.0.isRunning', true)
                ->reloadOnly(['serviceGroup', 'serviceItems'], fn (AssertableInertia $partial) => $partial
                    ->where('serviceGroup', 'agents')
                    ->where('serviceItems.group', 'agents')
                    ->missing('serviceSummary')
                    ->missing('serviceLog')
                    ->etc())
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        return RouteCall::as(Caller::User)->parameters(['group' => 'agents']);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
