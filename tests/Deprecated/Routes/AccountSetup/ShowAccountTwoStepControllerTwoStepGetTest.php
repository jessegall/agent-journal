<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Pages\Accounts\Setup\AccountTwoStepPage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The signed-in account is offered two-step sign-in, with Not now beside Turn it on.
 */
#[TestsRoute('GET', 'account-setup.two-step')]
final class ShowAccountTwoStepControllerTwoStepGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_offer_shows_both_ways_on(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())->get(route('account-setup.two-step'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountTwoStepPage::COMPONENT)
                ->where('notNowLabel', 'Not now')
                ->where('layout.primary.label', 'Turn it on')
                ->where('header.stage', 4)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
