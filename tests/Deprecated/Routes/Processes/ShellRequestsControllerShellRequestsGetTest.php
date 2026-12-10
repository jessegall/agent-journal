<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Http\Pages\ShellRequests\ShellRequestsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the command requests.
 */
#[TestsRoute('GET', 'processes.shell-requests')]
final class ShellRequestsControllerShellRequestsGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_the_requests_rules_and_waiting_bundles_come_with_the_page(): void
    {
        $this->journal->owner()->installProfiles();
        $this->openAcmeRequest();
        $this->journal->actAs('Owner');

        $this->get(route('processes.shell-requests'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(ShellRequestsPage::COMPONENT)
                ->has('requests.items', 1)
                ->where('requests.pager.page', 1)
                ->has('bundles.items')
                ->has('ruleItems'),
        );
    }

    public function test_a_search_with_no_match_finds_no_record_but_knows_requests_exist(): void
    {
        $this->journal->owner()->installProfiles();
        $this->openAcmeRequest();
        $this->journal->actAs('Owner');

        $this->get(route('processes.shell-requests', ['search' => 'no-such-operation']))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('search', 'no-such-operation')
                ->has('requests.items', 0)
                ->where('requests.hasRequests', true)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        $this->openAcmeRequest();

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
