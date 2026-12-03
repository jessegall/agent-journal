<?php

declare(strict_types=1);

namespace Tests\Routes;

use App\Http\Controllers\Web\LoginController;
use App\Http\Data\LoginInput;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The entry test of GET login: a guest reaches it, its page is not encrypted in the history, and a sign-out leaves the
 * history to be cleared on the page it lands on.
 */
#[TestsRoute('GET', 'login')]
final class LoginControllerLoginGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_guest_gets_the_sign_in_page_blank_and_neither_encrypted_nor_cleared(): void
    {
        $this->get(route('login'))->assertInertia(function (AssertableInertia $page): void {
            $page->component(LoginController::PAGE)
                ->where('title', 'Sign in')
                ->where('form', LoginInput::blank()->toArray());
            $this->assertArrayNotHasKey('encryptHistory', $page->toArray());
            $this->assertArrayNotHasKey('clearHistory', $page->toArray());
        });
    }

    public function test_a_local_journal_fills_the_form_with_its_own_account(): void
    {
        $this->app['env'] = 'local';
        $this->app['config']->set('journal.web.local_sign_in.email', 'sample@example.test');
        $this->app['config']->set('journal.web.local_sign_in.password', 'local-test-password');
        $filled = LoginInput::filledWith('sample@example.test', 'local-test-password');

        $this->get(route('login'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(LoginController::PAGE)->where('form', $filled->toArray()),
        );
    }

    public function test_signing_out_clears_the_history_on_the_page_it_lands_on(): void
    {
        $this->journal->owner();

        $signedOut = $this->actingAs($this->journal->ownerUser())->post(route('logout'));

        $signedOut->assertRedirect('/')->assertSessionHas(SessionKey::CLEAR_HISTORY, true);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest);
    }
}
