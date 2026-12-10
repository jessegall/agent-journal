<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\States;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\AgentSession;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use App\States\Data\StackTarget;
use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
use Domain\Plans\Commands\CancelPlan\CancelPlanCommand;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use Domain\Plans\Support\States\WorkOnPlansState;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * An agent that starts a plan gets the plan's working frame in the same command; the plan stays its current plan until
 * the plan is done or cancelled, and a user's start changes no stack.
 */
#[TestsState(WorkOnPlansState::class)]
final class WorkOnPlansStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'plans',
        'phases',
        'phase_tasks',
        'tasks',
        'agent_stacks',
        'shell_receipts',
    ];

    private const string PLAN = 'Build the release page';

    private PlanFixtureBuilder $plans;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
        $this->plans = $this->journal->fixtures(PlanFixtureBuilder::class)->plan(self::PLAN);
    }

    #[TimeLimit(seconds: 3, reason: 'It starts a plan through the bus twice, each with its stack transaction.')]
    public function test_an_agent_starting_a_plan_gets_its_working_frame_once(): void
    {
        $this->journal->actAs('Planner')->run(new StartPlanCommand($this->planId()));
        $this->journal->run(new StartPlanCommand($this->planId()));

        $this->journal->stateOn($this->planner(), $this->working(), fn (StateHandle $working) => $working
            ->steps([], fn (StateAssert $state) => $state->isOnTop()));
    }

    public function test_a_user_starting_a_plan_changes_no_stack(): void
    {
        $this->journal->actAs('Owner')->run(new StartPlanCommand($this->planId()));

        $this->journal->assertNoFrame($this->planner(), $this->app->make(StateBuilder::class)->make(new PlanWorkStart($this->planId())));
    }

    public function test_a_plan_frame_is_finished_once_the_plan_is_done_or_cancelled(): void
    {
        $this->journal
            ->pushState($this->planner(), $this->working())
            ->stateOn($this->planner(), $this->working(), fn (StateHandle $working) => $working
                ->steps([], fn (StateAssert $state) => $state->isOnTop()));

        $plan = $this->plans->planCalled(self::PLAN);
        $this->journal->actAs('Owner')->run(new CancelPlanCommand($plan->id, $plan->revision, 'No longer needed'));

        $this->journal->stateOn($this->planner(), $this->working(), fn (StateHandle $working) => $working
            ->steps([], fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_the_frame_shows_the_newest_counts_it_received_and_ignores_an_older_count_arriving_late(): void
    {
        $state = new WorkOnPlansState(new PlanWorkStart('plan-1'));

        $state->onPlanProgressChanged(new PlanProgressChanged('plan-1', 12, 3, 8, 2_000));
        $state->onPlanProgressChanged(new PlanProgressChanged('plan-1', 12, 2, 8, 1_000));
        $state->onPlanProgressChanged(new PlanProgressChanged('plan-2', 40, 9, 9, 3_000));

        $this->assertEquals(
            AgentText::of('plans.working_on', ['plan' => 12, 'finished' => 3, 'total' => 8]),
            $state->instruction(),
        );
    }

    public function test_the_plan_taken_last_is_in_focus_and_ending_it_focuses_the_one_before(): void
    {
        $state = new WorkOnPlansState(new PlanWorkStart('plan-1'));
        $target = new StackTarget('agent-1', 'session-1');

        $state->onPlanWorkAccepted(new PlanWorkAccepted($target, 'plan-2'));
        $focusedFirst = $state->stateSubject()->id;
        $state->onPlanCancelled(new PlanCancelled('plan-2', ActorReference::forAgent('agent-1')));

        $this->assertSame(['plan-2', 'plan-1'], [$focusedFirst, $state->stateSubject()->id]);
        $this->assertFalse($state->isFinished());
    }

    public function test_ending_another_plan_keeps_the_focus_and_ending_the_last_ends_the_state(): void
    {
        $state = new WorkOnPlansState(new PlanWorkStart('plan-1'));

        $state->onPlanWorkAccepted(new PlanWorkAccepted(new StackTarget('agent-1', 'session-1'), 'plan-2'));
        $state->onPlanFinished(new PlanFinished('plan-1', ActorReference::forAgent('agent-1')));
        $focused = $state->stateSubject()->id;
        $state->onPlanFinished(new PlanFinished('plan-2', ActorReference::forAgent('agent-1')));

        $this->assertSame('plan-2', $focused);
        $this->assertTrue($state->isFinished());
    }

    public function test_placing_a_task_notifies_the_plans_new_counts(): void
    {
        $phase = $this->plans->addPhaseTo(self::PLAN, 'Work')->phaseCalled('Work');
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('Write it');
        $this->journal->observeEvents(PlanProgressChanged::class);

        $this->journal->actAs('Owner')->run(new AddPhaseTasksCommand($phase->id, expectedRevision: $phase->revision, taskIds: [$task->id]));

        $this->journal->assertEventCount(PlanProgressChanged::class, 1)->assertEvent(
            PlanProgressChanged::class,
            fn (PlanProgressChanged $changed) => [
                $changed->hasFinished,
                $changed->total,
            ] === [
                0,
                1,
            ],
        );
    }

    /**
     * The work state a started plan puts on its planner's stack.
     */
    private function working(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new PlanWorkStart($this->planId()));
    }

    private function planId(): string
    {
        return $this->plans->planCalled(self::PLAN)->id;
    }

    private function planner(): AgentSession
    {
        return $this->journal->sessionOf('Planner');
    }
}
