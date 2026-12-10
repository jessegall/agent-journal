<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Layouts\Accounts\AccountsPageLayout;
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
    public function test_the_page_reads_the_selected_account_beside_the_list(): void
    {
        $journal = $this->journal->owner()->account('Home');
        $work = $journal->createAccount('Work');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsPageLayout::COMPONENT)
                ->has('results.items', 2)
                ->where('target.account.id', $work->id)
                ->where('target.account.driver', $work->driver->key)
                ->etc());
    }

    public function test_the_reader_names_the_account_new_starts_run_on_in_each_state(): void
    {
        $journal = $this->journal->owner()->account('Home')->account('Work')->signInAccount('Home')->signInAccount('Work');
        $home = $journal->accountCalled('Home');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('target.startAccountId', $home->id)
                ->where('target.hasStartDefault', false)
                ->etc());

        $journal->chooseStartDefault('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $home->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('target.startAccountId', $work->id)
                ->where('target.startAccountLabel', 'Work')
                ->where('target.hasStartDefault', true)
                ->etc());
    }

    public function test_with_no_account_signed_in_the_reader_names_none(): void
    {
        $journal = $this->journal->owner()->account('Home');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $journal->accountCalled('Home')->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('target.startAccountId', null)->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $journal->accountCalled('Work')->id])
            ->hiddenFrom('Member');
    }
}
