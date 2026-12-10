<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Http\Layouts\Accounts\AccountsPageLayout;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->where('account.id', $work->id)
                ->where('account.driver', $work->driver->key)
                ->where('sessionUsage.runningCount', 0)
                ->has('startAccount')
                ->etc());
    }

    public function test_the_start_account_alone_runs_no_session_read(): void
    {
        $journal = $this->journal->owner()->account('Home')->account('Work')->signInAccount('Home');
        $home = $journal->accountCalled('Home');
        $work = $journal->accountCalled('Work');
        DB::enableQueryLog();

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))->assertInertia(
            function (AssertableInertia $page) use ($home) {
                DB::flushQueryLog();
                $page->reloadOnly('startAccount', fn (AssertableInertia $reload) => $reload
                    ->where('startAccount.startAccountId', $home->id)
                    ->where('startAccount.hasStartDefault', false)
                    ->missing('account')
                    ->missing('sessionUsage')
                    ->etc());

                $this->assertSame(0, $this->sessionReadCount());
            },
        );
    }

    public function test_the_session_usage_alone_holds_the_session_counts(): void
    {
        $journal = $this->journal->owner()->account('Home');
        $home = $journal->accountCalled('Home');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $home->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('sessionUsage', fn (AssertableInertia $reload) => $reload
                ->where('sessionUsage.runningCount', 0)
                ->where('sessionUsage.recentStarts', [])
                ->missing('account')
                ->missing('startAccount')
                ->etc()),
        );
    }

    public function test_the_account_alone_holds_the_header(): void
    {
        $journal = $this->journal->owner()->account('Home');
        $home = $journal->accountCalled('Home');
        DB::enableQueryLog();

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $home->id]))->assertInertia(
            function (AssertableInertia $page) use ($home) {
                DB::flushQueryLog();
                $page->reloadOnly('account', fn (AssertableInertia $reload) => $reload
                    ->where('account.id', $home->id)
                    ->where('account.label', 'Home')
                    ->missing('sessionUsage')
                    ->missing('startAccount')
                    ->etc());

                $this->assertSame(0, $this->sessionReadCount());
            },
        );
    }

    public function test_the_selected_key_comes_from_the_address_without_reading_the_account(): void
    {
        $journal = $this->journal->owner()->account('Home');
        $work = $journal->createAccount('Work');
        DB::enableQueryLog();

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))->assertInertia(
            function (AssertableInertia $page) use ($work) {
                $page->where('selectedKey', $work->id)
                    ->where('results.items', fn (Collection $items) => $items->contains('key', $work->id));
                DB::flushQueryLog();
                $page->reloadOnly('selectedKey', fn (AssertableInertia $reload) => $reload
                    ->where('selectedKey', $work->id)
                    ->missing('account')
                    ->missing('sessionUsage')
                    ->missing('startAccount')
                    ->etc());

                $this->assertSame(0, $this->readsBoundTo($work->id));
            },
        );
    }

    public function test_the_reader_names_the_account_new_starts_run_on_in_each_state(): void
    {
        $journal = $this->journal->owner()->account('Home')->account('Work')->signInAccount('Home')->signInAccount('Work');
        $home = $journal->accountCalled('Home');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('startAccount.startAccountId', $home->id)
                ->where('startAccount.hasStartDefault', false)
                ->etc());

        $journal->chooseStartDefault('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $home->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('startAccount.startAccountId', $work->id)
                ->where('startAccount.startAccountLabel', 'Work')
                ->where('startAccount.hasStartDefault', true)
                ->etc());
    }

    public function test_with_no_account_signed_in_the_reader_names_none(): void
    {
        $journal = $this->journal->owner()->account('Home');

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $journal->accountCalled('Home')->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('startAccount.startAccountId', null)->etc());
    }

    /**
     * The statements since the log was last flushed that read agent sessions.
     */
    private function sessionReadCount(): int
    {
        $statements = array_column(DB::getQueryLog(), 'query');

        return count(array_filter($statements, fn (string $sql) => str_contains($sql, 'from "agent_sessions"')));
    }

    /**
     * The statements since the log was last flushed that name this id, such as a read of the account.
     */
    private function readsBoundTo(string $id): int
    {
        $bindings = array_column(DB::getQueryLog(), 'bindings');

        return count(array_filter($bindings, fn (array $values) => in_array($id, $values, true)));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $journal->accountCalled('Work')->id])
            ->hiddenFrom('Member');
    }
}
