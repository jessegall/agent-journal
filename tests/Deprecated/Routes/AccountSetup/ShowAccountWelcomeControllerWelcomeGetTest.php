<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Access\Exceptions\FirstAccountRefused;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountWelcomePage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A journal with no account opens on the welcome before its account steps; once an account exists it leads to sign-in.
 */
#[TestsRoute('GET', 'account-setup.welcome')]
final class ShowAccountWelcomeControllerWelcomeGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_journal_with_no_account_greets_and_offers_get_started(): void
    {
        $this->get(route('account-setup.welcome'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountWelcomePage::COMPONENT)
                ->where('layout.title', 'Welcome to your journal')
                ->where('layout.isCentred', true)
                ->where('header.stage', null)
                ->etc(),
        );
    }

    public function test_once_an_account_exists_it_leads_to_sign_in_with_the_note(): void
    {
        $this->journal->user('Ada');

        $this->get(route('account-setup.welcome'))
            ->assertRedirect(route('login'))
            ->assertInertiaFlash(FirstAccountRefused::NOTE_FLASH_KEY, FirstAccountRefused::SIGN_IN_NOTE);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest);
    }
}
