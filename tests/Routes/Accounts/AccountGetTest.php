<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Http\Controllers\AccountsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one account at its own address, beside the list of accounts.
 */
#[TestsRoute('GET', 'accounts.account')]
final class AccountGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_last_account_page_can_open_a_selected_account_from_the_first_page(): void
    {
        $journal = $this->journal->owner()
            ->installProfiles()
            ->chooseActiveAccount('codex', 'Account 01', '/journal/accounts/01');
        $first = $journal->chosenAccounts()['codex'];

        foreach (range(2, 26) as $number) {
            $journal->chooseActiveAccount('codex', sprintf('Account %02d', $number), "/journal/accounts/{$number}");
        }

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.account', ['account' => $first->id, 'page' => 2]))
            ->assertInertia(fn (AssertableInertia $inertia) => $inertia
                ->component(AccountsController::PAGE)
                ->where('accounts.total', 26)
                ->where('accounts.page', 2)
                ->has('accounts.rows', 1)
                ->where('accounts.rows.0.label', 'Account 26')
                ->where('reader.account.id', $first->id)
                ->where('reader.account.label', 'Account 01')
                ->etc());
    }

    public function test_a_signed_in_account_reads_its_defaults_for_new_starts(): void
    {
        $journal = $this->journal->owner()
            ->installProfiles()
            ->chooseActiveAccount('claude-code', 'Work', '/journal/accounts/work');
        $work = $journal->chosenAccounts()['claude-code'];
        $journal->asOwner(new SetStartDefaultsCommand($work->id, true, 'opus', 'high'));

        $this->actingAs($journal->ownerUser())->get(route('accounts.account', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.account.isStartDefault', true)
                ->where('reader.account.startModel', 'opus')
                ->where('reader.account.startEffort', 'high')
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()
            ->installProfiles()
            ->chooseActiveAccount('codex', 'Work', '/journal/accounts/work')
            ->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $journal->chosenAccounts()['codex']->id])
            ->hiddenFrom('Member');
    }
}
