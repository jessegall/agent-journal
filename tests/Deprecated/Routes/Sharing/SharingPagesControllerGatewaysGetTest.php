<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Sharing;

use App\Deprecated\Http\Pages\Gateways\GatewaysPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the share gateway settings.
 */
#[TestsRoute('GET', 'sharing.gateways')]
final class SharingPagesControllerGatewaysGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_whether_sharing_runs_the_revisions_and_the_configure_form(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sharing.gateways'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(GatewaysPage::COMPONENT)
                ->where('isSharingRunning', false)
                ->has('revisions', 0)
                ->has('configure.gatewayKeys'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
