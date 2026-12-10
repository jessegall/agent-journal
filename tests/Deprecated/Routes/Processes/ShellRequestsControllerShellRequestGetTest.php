<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Http\Pages\ShellRequest\ShellRequestPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one command request.
 */
#[TestsRoute('GET', 'processes.shell-request')]
final class ShellRequestsControllerShellRequestGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_the_request_of_the_route_is_sent_with_its_next_steps(): void
    {
        $this->journal->owner()->installProfiles();
        $this->openAcmeRequest();
        $this->journal->actAs('Owner');

        $this->get(route('processes.shell-request', ['request' => $this->requestId]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(ShellRequestPage::COMPONENT)
                ->where('detail.request.id', $this->requestId)
                ->has('detail.steps')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        $this->openAcmeRequest();

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'request' => $this->requestId,
            ]);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
