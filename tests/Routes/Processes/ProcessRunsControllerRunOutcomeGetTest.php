<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Http\Pages\RunOutcome\RunOutcomePage;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\RunOutcomeRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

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
        $this->app->make(RunOutcomeRecorder::class)
            ->record(ProcessRunResolver::forAnyoneWithId($run)->one()->resolve(), RunLogicalResult::Succeeded, RunResultSource::Signed);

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
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
