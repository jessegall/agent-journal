<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Http\Layouts\Accounts\AccountsPageLayout;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the sign-in of an account to sign it in again, by that account's own address.
 */
#[TestsRoute('GET', 'accounts.renewal')]
final class AccountsControllerRenewalGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_sign_in_opens_on_the_account_its_address_names(): void
    {
        $journal = $this->journal->owner()->account('Work', 'codex');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())->get(route('accounts.renewal', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(AccountsPageLayout::COMPONENT)
                ->where('renewed', $work->id)
                ->has('addForm.records', 1)
                ->missing('target')
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member')
            ->parameters(['account' => $journal->accountCalled('Work')->id]);
    }
}
