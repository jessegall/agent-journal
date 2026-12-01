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
 * The owner's Accounts page: every account by its label with its driver, and each driver an account can be added for
 * with what to paste to log it in.
 */
#[TestsRoute('GET', 'accounts.accounts')]
final class AccountsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_lists_the_accounts_and_the_drivers_to_add_one_for(): void
    {
        $journal = $this->journal->owner()->account('Work', 'codex');

        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsController::PAGE)
                ->where('accounts.0.label', 'Work')
                ->where('accounts.0.driver', 'codex')
                ->where('drivers', fn ($drivers) => collect($drivers)->pluck('key')->contains('codex'))
                ->where('drivers', fn ($drivers) => collect($drivers)->every(fn ($driver) => $driver['loginLabel'] !== ''))
                ->etc());
    }

    public function test_with_no_account_the_page_lists_none(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('accounts', 0)->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
