<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Pages\Accounts\Setup\AccountScanPage;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * Once Turn it on made the key, the scan step shows the QR code and the key in groups of four; before it, the offer.
 */
#[TestsRoute('GET', 'account-setup.scan')]
final class ShowAccountScanControllerScanGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_step_shows_the_code_and_the_key(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $this->app->make(EnableTwoFactorAuthentication::class)($owner);
        $key = implode(' ', str_split($owner->refresh()->two_factor_key, 4));

        $this->actingAs($owner)->get(route('account-setup.scan'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountScanPage::COMPONENT)
                ->where('twoFactorKey', $key)
                ->where('qrCode', $owner->twoFactorQrCodeSvg())
                ->etc(),
        );
    }

    public function test_without_a_key_it_leads_to_the_offer(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())->get(route('account-setup.scan'))
            ->assertRedirect(route('account-setup.two-step'));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->app->make(EnableTwoFactorAuthentication::class)($journal->ownerUser());

        return RouteCall::as(Caller::User);
    }
}
