<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Events\PageChanged;
use App\Http\Layouts\Accounts\AccountsPageLayout;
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
                ->component(AccountsPageLayout::COMPONENT)
                ->has('layout.items', 1)
                ->where('layout.items.0.label', 'Work')
                ->where('layout.items.0.account.driver', 'codex')
                ->where('layout.items.0.account.status', 'unauthenticated')
                ->missing('addForm')
                ->missing('target')
                ->etc());
    }

    public function test_with_no_account_the_page_lists_none(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.accounts'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('layout.items', 0)->etc());
    }

    public function test_the_listed_accounts_reload_when_a_page_change_arrives(): void
    {
        $this->actingAs($this->journal->owner()->account('Work')->ownerUser())->get(route('accounts.accounts'))
            ->assertViewHas('page', fn (array $page) => in_array(
                PageChanged::NAME,
                $page['liveProps']['layout']['listeners'][0]['events'],
                true,
            ));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
