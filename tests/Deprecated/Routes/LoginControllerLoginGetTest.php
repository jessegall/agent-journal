<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes;

use App\Deprecated\Http\Data\LoginInput;
use App\Deprecated\Http\Pages\Login\LoginPage;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The entry test of GET login: a guest reaches it on a journal with an account, and is led into setup on one with none;
 * its page is not encrypted in the history, and a sign-out leaves the history to be cleared on the page it lands on.
 */
#[TestsRoute('GET', 'login')]
final class LoginControllerLoginGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_guest_gets_the_sign_in_page_blank_and_neither_encrypted_nor_cleared(): void
    {
        $this->journal->user('Ada');

        $this->get(route('login'))->assertInertia(function (AssertableInertia $page): void {
            $page->component(LoginPage::COMPONENT)
                ->where('title', 'Sign in')
                ->where('form', LoginInput::blank()->toArray());
            $this->assertArrayNotHasKey('encryptHistory', $page->toArray());
            $this->assertArrayNotHasKey('clearHistory', $page->toArray());
        });
    }

    public function test_a_local_journal_fills_the_form_with_its_account(): void
    {
        $this->app['env'] = 'local';
        $this->app['config']->set('journal.web.local_sign_in.email', 'sample@example.test');
        $this->app['config']->set('journal.web.local_sign_in.password', 'local-test-password');
        $filled = LoginInput::filledWith('sample@example.test', 'local-test-password');
        $this->journal->user('Ada');

        $this->get(route('login'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(LoginPage::COMPONENT)->where('form', $filled->toArray()),
        );
    }

    public function test_a_journal_with_no_account_leads_into_setup(): void
    {
        $this->get(route('login'))->assertRedirect(route('account-setup.welcome'));
    }

    public function test_the_page_is_drawn_in_the_setup_frame_under_the_journals_name(): void
    {
        $this->journal->user('Ada');

        $this->get(route('login'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(LoginPage::COMPONENT)
                ->where('header.stage', null)
                ->where('throttledNote', LoginPage::THROTTLED_NOTE)
                ->has('layout.primary')
                ->etc(),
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
        $journal->user('Ada');

        return RouteCall::as(Caller::Guest);
    }
}
