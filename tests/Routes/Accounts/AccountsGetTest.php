<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Http\Controllers\AccountsController;
use App\Http\Middleware\Web\HandleInertiaRequests;
use App\Http\Responses\LoaderProps;
use App\Web\Values\LoaderInput;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens their accounts.
 */
#[TestsRoute('GET', 'accounts.accounts')]
final class AccountsGetTest extends GuardedRouteEntryTestCase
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
            ->get(route('accounts.accounts', ['page' => 2, 'account' => $first->id]))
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
        $journal = $this->journal->owner()->installProfiles()->chooseActiveAccount('claude-code', 'Work', '/journal/accounts/work');
        $work = $journal->chosenAccounts()['claude-code'];
        $journal->asOwner(new SetStartDefaultsCommand($work->id, true, 'opus', 'high'));

        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts', ['account' => $work->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.account.isStartDefault', true)
                ->where('reader.account.startModel', 'opus')
                ->where('reader.account.startEffort', 'high')
                ->etc());
    }

    public function test_the_accounts_link_from_new_chat_has_a_way_back(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts', ['back' => '/?newChat=1']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('back', '/?newChat=1')->etc());
    }

    public function test_a_way_back_to_another_site_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())
            ->get(route('accounts.accounts', ['back' => '//elsewhere.example/']))
            ->assertSessionHasErrors('back');
    }

    public function test_adding_an_account_sends_the_sign_in_form_and_a_bad_add_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts', ['add' => '1']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('accounts.addForm.methods')->where('reader', null)->etc());
        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts', ['add' => 'false']))
            ->assertSessionHasErrors('add');
    }

    public function test_a_loader_only_request_does_not_read_the_page(): void
    {
        $journal = $this->journal->owner();
        $uri = route('accounts.accounts', [], false);
        $prop = 'load_accounts_sign_in_receipt';
        $token = 'receipt-call';
        $payload = json_encode([
            'token' => $token,
            'input' => ['key' => 'unsubmitted-key', 'driver' => 'codex'],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($journal->ownerUser())->get($uri, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $this->app->make(HandleInertiaRequests::class)->version(
                Request::create($uri),
            ),
            'X-Inertia-Partial-Component' => AccountsController::PAGE,
            'X-Inertia-Partial-Data' => $prop,
            LoaderProps::HEADER => 'accounts.sign-in-receipt',
            LoaderInput::HEADER => rtrim(strtr(base64_encode($payload), '+/', '-_'), '='),
        ])->assertOk()
            ->assertJsonPath("props.{$prop}.token", $token)
            ->assertJsonPath("props.{$prop}.status", 'ok')
            ->assertJsonMissingPath('props.title')
            ->assertJsonMissingPath('props.accounts')
            ->assertJsonMissingPath('props.reader');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
