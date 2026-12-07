<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        return RouteCall::as(Caller::User)->parameters(['group' => 'agents']);
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
