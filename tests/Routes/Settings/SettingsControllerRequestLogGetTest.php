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
 * The owner opens the request log in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.request-log')]
final class SettingsControllerRequestLogGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.request-log'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsController::PAGE)
                ->where('section', 'request-log')
                ->where('layout.selectedKey', 'request-log')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
