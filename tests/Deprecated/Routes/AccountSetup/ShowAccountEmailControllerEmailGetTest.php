<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountEmailPage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The email step greets the user by the first name they gave and fills the email given before.
 */
#[TestsRoute('GET', 'account-setup.email')]
final class ShowAccountEmailControllerEmailGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_step_greets_by_first_name(): void
    {
        $draft = AccountDraftData::blank()->withName('Ada', 'Lovelace')->withEmail('ada@example.test');

        $this->withSession([AccountDraftData::SESSION_KEY => $draft->toArray()])->get(route('account-setup.email'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(AccountEmailPage::COMPONENT)
                ->where('layout.title', 'Nice to meet you, Ada')
                ->where('email', 'ada@example.test')
                ->where('header.stage', 2)
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest);
    }
}
