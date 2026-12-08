<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Enums\SignInReceiptStatus;
use App\Http\Enums\PageData;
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

    public function test_a_followed_start_is_read_and_listened_to_by_its_key_alone(): void
    {
        $address = route('accounts.new', ['receiptKey' => 'start-1', 'receiptDriver' => 'claude']);
        $listenedTo = PageData::SignInReceipts->eventNameFor('start-1');

        $this->actingAs($this->journal->owner()->ownerUser())->get($address)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('signInReceipt.status', SignInReceiptStatus::Unknown->value)
                ->etc())
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['signInReceipt']['listeners'][0]['events']
                === [$listenedTo]);
    }

    public function test_a_followed_renewal_with_no_receipt_reads_as_unknown(): void
    {
        $owner = $this->journal->owner()->account('Work');
        $account = $this->journal->accountCalled('Work')->id;
        $address = route('accounts.new', ['receiptKey' => 'never-sent', 'receiptAccount' => $account]);

        $this->actingAs($owner->ownerUser())->get($address)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('signInReceipt.status', SignInReceiptStatus::Unknown->value)
                ->where('signInReceipt.attemptId', null)
                ->etc());
    }

    public function test_no_start_followed_reads_no_receipt(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->get(route('accounts.new'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('signInReceipt', null)->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->account('Work')->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
