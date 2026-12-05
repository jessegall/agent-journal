<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Controllers\SettingsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one service's log in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.service')]
final class SettingsControllerServiceGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_services_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.service', ['group' => 'engine', 'service' => 'scheduler']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsController::PAGE)
                ->where('section', 'services')
                ->where('serviceGroup', 'engine')
                ->where('service', 'scheduler')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User)->parameters(['group' => 'engine', 'service' => 'scheduler']);
    }
}
