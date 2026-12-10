<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Http\Pages\RunList\RunListPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the runs.
 */
#[TestsRoute('GET', 'processes.runs')]
final class ProcessRunsControllerRunsGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_the_runs_are_sent(): void
    {
        $this->send($this->arrangedCall(), Caller::User)->assertInertia(
            fn (AssertableInertia $page) => $page->component(RunListPage::COMPONENT)->has('items'),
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
