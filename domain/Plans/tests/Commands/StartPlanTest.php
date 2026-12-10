<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Access\Models\User;
use App\Actors\Exceptions\ActorContextMissing;
use App\States\Contracts\StateBuilder;
use App\States\StackTransaction;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Dtos\PlanListSelection;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Exceptions\StartRefused;
use Domain\Plans\Support\PlanSource;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Fixtures\Hooks\TestFailure;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A planned plan starts once and says who started it; a paused plan, a start that rolls back and a request with no
 * actor leave it as it was and announce nothing.
 */
#[TestsCommand(StartPlanCommand::class)]
final class StartPlanTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The bus commits StartPlanCommand for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'plans',
        'phases',
        'phase_tasks',
        'tasks',
        'links',
        'assignments',
        'users',
        'number_groups',
        'shell_receipts',
        'agent_stacks',
    ];

    private PlanFixtureBuilder $plans;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plans = $this->journal->owner()->fixtures(PlanFixtureBuilder::class)->plan('Release');
        $this->journal->observeEvents(PlanStarted::class);
    }

    public function test_a_planned_plan_starts_once_and_says_who_started_it(): void
    {
        $plan = $this->plans->planCalled('Release')->id;

        $this->journal->run(new StartPlanCommand($plan));

        $this->plans->assertStatus('Release', PlanStatus::Started);

        $this->journal->assertEvent(
            PlanStarted::class,
            fn (PlanStarted $event) => $event->planId === $plan && $event->startedBy->type === User::storedType(),
        );
    }

    public function test_starting_a_started_plan_again_changes_nothing_and_raises_nothing(): void
    {
        $plan = $this->plans->planCalled('Release')->id;

        $this->journal->run(new StartPlanCommand($plan));
        $this->journal->run(new StartPlanCommand($plan));

        $this->journal->assertEventCount(PlanStarted::class, 1);
    }

    public function test_the_plan_goes_on_the_starting_agents_stack(): void
    {
        $this->journal->agent('Planner');
        $plan = $this->plans->planCalled('Release')->id;
        $this->journal->actAs('Planner')->run(new StartPlanCommand($plan));

        $working = $this->app->make(StateBuilder::class)->make(new PlanWorkStart($plan));
        $this->journal->stateOn('Planner', $working, fn (StateHandle $state) => $state->steps(
            [],
            fn (StateAssert $stack) => $stack->isOnTop(),
        ));
    }

    public function test_a_paused_plan_is_refused_and_stays_paused(): void
    {
        $this->plans->pausedPlan('Later');
        $this->journal->observeEvents(PlanStarted::class);

        $this->journal->assertRefused(
            StartRefused::class,
            fn () => $this->journal->run(new StartPlanCommand($this->plans->planCalled('Later')->id)),
        );

        $this->plans->assertStatus('Later', PlanStatus::Paused);
        $this->journal->assertEventCount(PlanStarted::class, 0);
    }

    public function test_a_start_that_rolls_back_raises_nothing(): void
    {
        $plan = $this->plans->planCalled('Release')->id;

        try {
            $this->app->make(StackTransaction::class)->run(function () use ($plan): void {
                $this->journal->run(new StartPlanCommand($plan));

                throw TestFailure::failedAfterTheStart();
            });
        } catch (TestFailure) {
            $this->plans->assertStatus('Release', PlanStatus::Planned);
            $this->journal->assertEventCount(PlanStarted::class, 0);
        }
    }

    public function test_the_read_offers_the_start_by_the_same_rule(): void
    {
        $this->plans->pausedPlan('Later');
        $canStart = [];

        foreach ($this->app->make(PlanSource::class)->list(new PlanListSelection())->cards as $card) {
            $canStart[$card->id] = $card->canStart;
        }

        [$release, $later] = [
            $this->plans->planCalled('Release')->id,
            $this->plans->planCalled('Later')->id,
        ];

        $this->assertSame([true, false], [$canStart[$release], $canStart[$later]]);
    }

    public function test_a_request_without_an_actor_cannot_start(): void
    {
        $plan = $this->plans->planCalled('Release')->id;

        $this->journal->asGuest()->assertRefused(
            ActorContextMissing::class,
            fn () => $this->journal->runUnkeyed(new StartPlanCommand($plan)),
        );

        $this->plans->assertStatus('Release', PlanStatus::Planned);
    }
}
