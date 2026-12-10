<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Pages\Accounts\Setup\AccountBackupCodesPage;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The backup codes of the two-step sign-in just turned on are shown to save.
 */
#[TestsRoute('GET', 'account-setup.backup-codes')]
final class ShowAccountBackupCodesControllerBackupCodesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_codes_are_shown(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $this->app->make(EnableTwoFactorAuthentication::class)($owner);

        $this->actingAs($owner)->get(route('account-setup.backup-codes'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountBackupCodesPage::COMPONENT)
                ->where('codes', $owner->refresh()->recoveryCodes())
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->app->make(EnableTwoFactorAuthentication::class)($journal->ownerUser());

        return RouteCall::as(Caller::User);
    }
}
