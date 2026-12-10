<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the services in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.services')]
final class SettingsControllerServicesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($journal->ownerUser())->get(route('settings.services'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'services')
                ->where('selectedKey', 'services')
                ->has('serviceSummary.engine')
                ->has('serviceSummary.agents')
                ->where('serviceItems.group', 'engine')
                ->missing('serviceLog')
                ->etc(),
        );
    }

    public function test_each_root_reloads_alone(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($journal->ownerUser())->get(route('settings.services'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('serviceSummary', fn (AssertableInertia $partial) => $partial
                    ->has('serviceSummary.engineDown')
                    ->missing('serviceItems')
                    ->missing('serviceLog')
                    ->etc())
                ->reloadOnly('serviceItems', fn (AssertableInertia $partial) => $partial
                    ->has('serviceItems.items')
                    ->missing('serviceSummary')
                    ->missing('serviceLog')
                    ->etc()),
        );
    }

    public function test_the_summary_reads_no_container_usage(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $listed = (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/containers-list.json'));
        Http::fake(['*' => Http::response($listed)]);

        $this->actingAs($journal->ownerUser())->get(route('settings.services'))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('serviceSummary', fn (AssertableInertia $partial) => $partial
                ->where('serviceSummary.agents.isAvailable', true)
                ->where('serviceSummary.agents.count', 2)
                ->etc()),
        );

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/stats'));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        return RouteCall::as(Caller::User);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
