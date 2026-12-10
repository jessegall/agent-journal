<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountNamePage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The name step shows the first of the account's four stages, filled with the name this browser gave before.
 */
#[TestsRoute('GET', 'account-setup.name')]
final class ShowAccountNameControllerNameGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_step_is_filled_with_the_name_given_before(): void
    {
        $draft = AccountDraftData::blank()->withName('Ada', 'Lovelace');

        $this->withSession([AccountDraftData::SESSION_KEY => $draft->toArray()])->get(route('account-setup.name'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(AccountNamePage::COMPONENT)
                ->where('draft.firstName', 'Ada')
                ->where('draft.lastName', 'Lovelace')
                ->where('header.stage', 1)
                ->where('header.stageCount', 6)
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest);
    }
}
