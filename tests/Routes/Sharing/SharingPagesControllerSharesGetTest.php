<?php

declare(strict_types=1);

namespace Tests\Routes\Sharing;

use App\Http\Controllers\Sharing\SharingPagesController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the list of shares.
 */
#[TestsRoute('GET', 'sharing.shares')]
final class SharingPagesControllerSharesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_its_filters_and_the_shares(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sharing.shares'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SharingPagesController::SHARES_PAGE)
                ->has('filters')
                ->has('shares.items')
                ->where('shares.after', null),
        );
    }

    public function test_a_bad_cursor_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sharing.shares', ['after' => 'invalid']))
            ->assertSessionHasErrors('after');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
