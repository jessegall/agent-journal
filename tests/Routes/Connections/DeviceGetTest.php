<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Controllers\Connections\ConnectPagesController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the approval of the terminal that shows this code; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'connections.device')]
final class DeviceGetTest extends GuardedRouteEntryTestCase
{
    public function test_an_unknown_code_finds_no_request(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('connections.device', ['code' => 'ABCD-EFGH']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ConnectPagesController::DEVICE_PAGE)->where('request', null),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'code' => 'ABCD-EFGH',
            ])
            ->hiddenFrom('Member');
    }
}
