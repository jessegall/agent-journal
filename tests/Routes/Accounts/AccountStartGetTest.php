<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Controllers\AccountStartController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the start of an agent's session on an account.
 */
#[TestsRoute('GET', 'accounts.account-start')]
final class AccountStartGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_start_sends_its_account_with_its_state_its_driver_and_its_times(): void
    {
        $this->send($this->arrangedCall(), Caller::User)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(AccountStartController::PAGE)
                ->has('start.accountLabel')
                ->has('start.accountStatus')
                ->has('start.driver')
                ->has('start.startedAt'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $opened = $journal->owner()
            ->installProfiles()
            ->user('Member')
            ->chooseActiveAccounts()
            ->idleAgent('Main')
            ->enrollHost('Mac', [base_path()])
            ->withAgent('Main', fn (TestAgent $main) => $main->openRuntime('Mac', base_path()))
            ->openedRuntimeOf('Main');

        return RouteCall::as(Caller::User)
            ->parameters([
                'session' => $opened->sessionId,
            ])
            ->hiddenFrom('Member');
    }
}
