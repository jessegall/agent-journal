<?php

declare(strict_types=1);

namespace Tests\Routes\Web;

use App\Http\Controllers\Runtimes\RuntimesController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the runtimes window.
 */
#[TestsRoute('GET', 'web.runtimes')]
final class RuntimesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_runtimes(): void
    {
        $journal = $this->journal->owner()->installProfiles()->idleAgent('Reader');

        $this->actingAs($journal->ownerUser())->get(route('web.runtimes'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RuntimesController::PAGE)->has('runtimes'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
