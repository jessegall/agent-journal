<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Http\Pages\ProcessRuns\Outcome as RunOutcomePageData;
use App\Http\Pages\ProcessRuns\OutcomeBuilder as RunOutcomePageBuilder;
use App\Http\Pages\Records\Partials\ReadReceipt;
use App\Models\Runs\ProcessRun;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\RunOutcomes;
use App\Web\Creation\PageFactory;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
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
final class RunOutcomeGetTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    public function test_the_outcome_builder_uses_the_effective_run_route(): void
    {
        $this->journal->owner();
        $this->openAcmeRequest();
        $run = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;
        $this->app->make(RunOutcomes::class)
            ->record(ProcessRun::findForAnyActor($run), RunLogicalResult::Succeeded, RunResultSource::Signed);
        $this->journal->actAs('Owner');
        $visit = Request::create("/processes/runs/{$run}/outcome?run=ignored");
        $route = new Route('GET', '/processes/runs/{run}/outcome', []);
        $route->bind($visit);
        $visit->setRouteResolver(static fn () => $route);
        $factory = new PageFactory($this->app);
        $factory->register(RunOutcomePageData::class, RunOutcomePageBuilder::class);

        $root = $factory->create(RunOutcomePageData::class, $visit)->root;

        $receipt = $root->children[1]->children[2];

        $this->assertInstanceOf(ReadReceipt::class, $receipt);
        $this->assertSame(['targetKey' => 'run', 'targetId' => $run], $receipt->toArray()['props']);
    }

    public function test_a_run_with_no_outcome_yet_is_a_declared_layout_that_says_so_and_marks_nothing(): void
    {
        $this->send($this->arrangedCall(), Caller::User)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.0.style', 'page-head')
                ->has('page.data.root.children.1.children', 1)
                ->where('page.data.root.children.1.children.0.key', 'unavailable')
                ->where('page.data.root.children.1.children.0.style', 'status')
                ->missing('page.data.shown'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $runId = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'run' => $runId,
            ]);
    }
}
