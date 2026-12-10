<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Http\Pages\Accounts\Setup\AccountPasswordPage;
use App\Http\Requests\Accounts\Setup\CreateFirstAccountRequest;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The password step shows what a password needs under the field.
 */
#[TestsRoute('GET', 'account-setup.password')]
final class ShowAccountPasswordControllerPasswordGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_step_shows_what_a_password_needs(): void
    {
        $this->get(route('account-setup.password'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountPasswordPage::COMPONENT)
                ->where('passwordHint', CreateFirstAccountRequest::PASSWORD_HINT)
                ->where('layout.primary.label', 'Create account')
                ->where('header.stage', 3)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest);
    }
}
