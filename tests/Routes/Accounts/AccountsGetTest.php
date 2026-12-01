<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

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
    public function test_the_accounts_link_from_new_chat_has_a_way_back(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->actingAs($journal->ownerUser())->get(route('accounts.accounts', ['back' => '/?newChat=1']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('back', '/?newChat=1')->etc());
    }

    public function test_the_accounts_and_the_one_shown_are_read_again_when_the_viewers_page_changes(): void
    {
        $journal = $this->journal->owner();

        $page = $this->actingAs($journal->ownerUser())->get(route('accounts.accounts'))->viewData('page');

        $this->assertSame(['accounts', 'reader'], array_keys(array_intersect_key(
            $page['liveProps'] ?? [],
            ['accounts' => true, 'reader' => true],
        )));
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
