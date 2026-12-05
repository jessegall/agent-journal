<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Events\PageChanged;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the add-account sign-in beside the account list by its own address.
 */
#[TestsRoute('GET', 'accounts.new')]
final class AccountsControllerNewGetTest extends GuardedRouteEntryTestCase
{
    public function test_adding_an_account_offers_each_drivers_sign_in_methods(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.new'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('addForm.methods', fn (Collection $drivers) => $drivers->pluck('driver')->all() === ['claude', 'codex'])
                ->where('addForm.methods.0.methods', fn ($methods) => count($methods) === 3)
                ->etc());
    }

    public function test_the_wizard_and_the_listed_accounts_reload_when_a_page_change_arrives(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.new'))
            ->assertViewHas('page', fn (array $page) => in_array(
                PageChanged::NAME,
                $page['liveProps']['addForm']['listeners'][0]['events'],
                true,
            ) && in_array(PageChanged::NAME, $page['liveProps']['layout']['listeners'][0]['events'], true));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
