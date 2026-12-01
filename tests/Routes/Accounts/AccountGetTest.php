<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Controllers\AccountsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one account at its own address, on the Accounts page with every account and the drivers to add one
 * for.
 */
#[TestsRoute('GET', 'accounts.account')]
final class AccountGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_lists_the_accounts_with_their_driver(): void
    {
        $journal = $this->journal->owner()->account('Work')->account('Home');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsController::PAGE)
                ->has('accounts', 2)
                ->where('accounts.0.label', 'Home')
                ->where('accounts.1.id', $work->id)
                ->where('accounts.1.driver', $work->driver)
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $journal->accountCalled('Work')->id])
            ->hiddenFrom('Member');
    }
}
