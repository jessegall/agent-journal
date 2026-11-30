<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the command requests.
 */
#[TestsRoute('GET', 'processes.command-requests')]
final class CommandRequestsGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_a_table_reload_preserves_the_independent_review_props(): void
    {
        $this->journal->owner();
        $this->openAcmeRequest();
        $this->journal->actAs('Owner');

        $this->get(route('processes.command-requests'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('page.data.renderer', 'processes:pages/requests/Index')
                ->has('review_requests.data.view.rows', 1)
                ->missing('review_rules')
                ->missing('review_bundles')
                ->reloadOnly('review_requests', fn (AssertableInertia $reloaded) => $reloaded
                    ->missing('page')
                    ->missing('review_rules')
                    ->missing('review_bundles')
                    ->where('review_requests.data.view.paging.page', 1)),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User);
    }
}
