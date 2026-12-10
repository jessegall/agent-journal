<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Pages\Accounts\Setup\AccountDonePage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The end of the account steps greets the user by the first word of their name.
 */
#[TestsRoute('GET', 'account-setup.done')]
final class ShowAccountDoneControllerDoneGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_end_greets_by_first_name(): void
    {
        $this->journal->owner('Ada Lovelace');

        $this->actingAs($this->journal->ownerUser())->get(route('account-setup.done'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountDonePage::COMPONENT)
                ->where('layout.title', "You're all set, Ada")
                ->where('layout.primary.label', 'Connect a project')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
