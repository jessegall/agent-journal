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
final class AccountsControllerAccountGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_reads_the_chosen_account_beside_the_list(): void
    {
        $journal = $this->journal->owner()->account('Home');
        $work = $journal->createAccount('Work');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsController::PAGE)
                ->has('layout.rows', 2)
                ->where('reader.account.id', $work->id)
                ->where('reader.account.driver', $work->driver)
                ->etc());
    }

    public function test_the_reader_names_the_account_new_starts_run_on_in_each_state(): void
    {
        $journal = $this->journal->owner()->account('Home')->account('Work')->signInAccount('Home')->signInAccount('Work');
        $home = $journal->accountCalled('Home');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.startAccountId', $home->id)
                ->where('reader.hasStartDefault', false)
                ->etc());

        $journal->chooseStartDefault('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $home->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.startAccountId', $work->id)
                ->where('reader.startAccountLabel', 'Work')
                ->where('reader.hasStartDefault', true)
                ->etc());
    }

    public function test_with_no_account_signed_in_the_reader_names_none(): void
    {
        $journal = $this->journal->owner()->account('Home');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $journal->accountCalled('Home')->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('reader.startAccountId', null)->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $journal->accountCalled('Work')->id])
            ->hiddenFrom('Member');
    }
}
