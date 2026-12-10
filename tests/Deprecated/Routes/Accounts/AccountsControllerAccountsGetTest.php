<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Accounts\AccountsPageLayout;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->component(AccountsPageLayout::COMPONENT)
                ->has('results.items', 1)
                ->where('results.items.0.label', 'Work')
                ->where('results.items.0.account.driver', 'codex')
                ->where('results.items.0.account.status', 'unauthenticated')
                ->missing('addForm')
                ->missing('target')
                ->etc());
    }

    public function test_with_no_account_the_page_lists_none(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('results.items', 0)->etc());
    }

    public function test_the_listed_accounts_reload_when_the_accounts_change(): void
    {
        $this->actingAs($this->journal->owner()->account('Work')->ownerUser())->get(route('accounts.accounts'))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['results']['listeners'][0]['events']
                === [PageData::Accounts->eventName()]);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
