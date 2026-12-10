<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Http\Pages\RunOutcome\RunOutcomePage;
use App\Deprecated\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the outcome of one run.
 */
#[TestsRoute('GET', 'processes.run-outcome')]
final class ProcessRunsControllerRunOutcomeGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_a_recorded_outcome_is_sent_for_the_run_of_the_route(): void
    {
        $this->journal->owner()->installProfiles();
        $this->openAcmeRequest();
        $run = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;
        $this->journal->asSystem(new RecordRunOutcomeCommand($run, RunLogicalResult::Succeeded, RunResultSource::Signed));

        $this->actingAs($this->journal->ownerUser())->get(route('processes.run-outcome', ['run' => $run]).'?run=ignored')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(RunOutcomePage::COMPONENT)
                ->where('runId', $run)
                ->has('summary.label'));
    }

    public function test_a_run_with_no_outcome_yet_sends_none(): void
    {
        $this->send($this->arrangedCall(), Caller::User)->assertInertia(
            fn (AssertableInertia $page) => $page->component(RunOutcomePage::COMPONENT)->where('summary', null)->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        $this->openAcmeRequest();
        $runId = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'run' => $runId,
            ]);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
