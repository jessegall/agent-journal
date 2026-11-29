<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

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
    public function test_the_start_shows_its_account_with_its_state_its_driver_and_its_times_under_a_head_bar(): void
    {
        $this->send($this->arrangedCall(), Caller::User)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.0.style', 'page-head')
                ->where('page.data.root.children.0.children.0.key', 'title')
                ->where('page.data.root.children.1.style', 'page-body')
                ->where('page.data.root.children.1.children.0.children.0.key', 'started')
                ->where('page.data.root.children.1.children.0.children.1.key', 'ended')
                ->where('page.data.root.children.1.children.1.rows.0.key', 'account')
                ->where('page.data.root.children.1.children.1.rows.0.trailing.0.key', 'state')
                ->where('page.data.root.children.1.children.1.rows.1.key', 'driver')
                ->missing('page.data.shown'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $opened = $journal->owner()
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
