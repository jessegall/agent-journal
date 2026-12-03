<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Controllers\AccountsController;
use Illuminate\Support\Collection;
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
final class AccountsControllerAccountsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_lists_the_accounts_as_signed_out_until_their_login_is_there(): void
    {
        $journal = $this->journal->owner()->account('Work', 'codex');

        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsController::PAGE)
                ->has('layout.rows', 1)
                ->where('layout.rows.0.label', 'Work')
                ->where('layout.rows.0.account.driver', 'codex')
                ->where('layout.rows.0.account.status', 'unauthenticated')
                ->where('addForm', null)
                ->missing('reader')
                ->etc());
    }

    public function test_adding_an_account_offers_each_drivers_sign_in_methods(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.accounts', ['add' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('addForm.methods', fn (Collection $drivers) => $drivers->pluck('driver')->all() === ['claude', 'codex'])
                ->where('addForm.methods.0.methods', fn ($methods) => count($methods) === 3)
                ->etc());
    }

    public function test_with_no_account_the_page_lists_none(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('layout.rows', 0)->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
