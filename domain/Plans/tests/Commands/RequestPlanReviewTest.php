<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Bus\Contracts\CommandBus;
use App\States\Contracts\StateBuilder;
use Closure;
use Domain\Plans\Commands\AddPhase\AddPhaseCommand;
use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
use Domain\Plans\Commands\CancelPlan\CancelPlanCommand;
use Domain\Plans\Commands\CancelPlanReview\CancelPlanReviewCommand;
use Domain\Plans\Commands\EditPlan\EditPlanCommand;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Commands\EditTask\EditTaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use PhpOption\Option;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A plan under review holds still. Requesting a review puts the plan in Reviewing and refuses
 * every change to it, its phases and its tasks until the review is cancelled or decided; no copy of the plan is made.
 */
#[TestsCommand(RequestPlanReviewCommand::class)]
final class RequestPlanReviewTest extends TestCase
{
    use CommitsHookRecords;

    private const string BRIEF = 'Read the notes.';

    private const string NEW_BRIEF = 'Read the new notes.';

    private const array TABLES = [
        'users',
        'plans',
        'phases',
        'phase_tasks',
        'plan_review_editions',
        'tasks',
        'shell_receipts',
        'number_groups',
        'agent_stacks',
    ];

    /**
     * @return iterable<string, array{Closure(self, Plan, Task): mixed}>
     */
    public static function changes(): iterable
    {
        yield 'editing the plan' => [fn (self $test, Plan $plan) => $test->runCommand(
            new EditPlanCommand($plan->id, $plan->revision, 'Another title'),
        )];
        yield 'cancelling the plan' => [fn (self $test, Plan $plan) => $test->runCommand(
            new CancelPlanCommand($plan->id, $plan->revision, 'Not needed.'),
        )];
        yield 'adding a phase' => [fn (self $test, Plan $plan) => $test->runCommand(new AddPhaseCommand($plan->id, 'Checking'))];
        yield 'adding a task to a phase' => [function (self $test, Plan $plan): void {
            $phase = $plan->phases()->sole();
            $test->runCommand(new AddPhaseTasksCommand(
                $phase->id,
                expectedRevision: $phase->revision,
                taskIds: [Task::factory()->create()->id],
            ));
        }];
        yield 'editing a task of the plan' => [fn (self $test, Plan $plan, Task $task) => $test->runCommand(
            new EditTaskCommand($task->id, $task->revision, brief: self::NEW_BRIEF),
        )];
    }

    public function test_a_requested_review_holds_the_plan_and_a_withdrawal_frees_it(): void
    {
        [$plan, $task] = $this->planWithTask();

        $reviewId = $this->runCommand(new RequestPlanReviewCommand($plan->id, [$this->owner()]))->get()->id;

        $this->assertSame(PlanStatus::Reviewing, $plan->refresh()->status);
        $this->assertSame(1, PlanReviewEdition::query()->whereKey($reviewId)->sole()->number);
        $this->assertThrows(fn () => $this->runCommand(new StartPlanCommand($plan->id)));

        $this->runCommand(new CancelPlanReviewCommand($plan->id));

        $this->assertSame(PlanStatus::Planned, $plan->refresh()->status);
        $review = PlanReviewEdition::query()->whereKey($reviewId)->sole();
        $this->assertSame(PlanReviewStatus::Cancelled, $review->status);
        $this->assertSame($this->journal->ownerUser()->id, $review->decided_by_id);

        $this->runCommand(new EditTaskCommand($task->id, $task->refresh()->revision, brief: self::NEW_BRIEF));
        $this->assertSame(self::NEW_BRIEF, $task->refresh()->brief);

        $nextReviewId = $this->runCommand(new RequestPlanReviewCommand($plan->id, [$this->owner()]))->get()->id;
        $this->assertSame(2, PlanReviewEdition::query()->whereKey($nextReviewId)->sole()->number);
    }

    /**
     * @param  Closure(self, Plan, Task): mixed  $change
     */
    #[DataProvider('changes')]
    public function test_a_change_to_a_plan_under_review_is_refused(Closure $change): void
    {
        [$plan, $task] = $this->planWithTask();
        $this->runCommand(new RequestPlanReviewCommand($plan->id, [$this->owner()]));

        $expectedMessage = PlanUnderReview::forPlan($plan->number)->getMessage();
        $this->assertThrows(
            fn () => $change($this, $plan->refresh(), $task->refresh()),
            PlanUnderReview::class,
            $expectedMessage,
        );

        $this->assertSame(PlanStatus::Reviewing, $plan->refresh()->status);
        $this->assertSame(self::BRIEF, $task->refresh()->brief);
        $this->assertSame(1, $plan->phases()->count());
    }

    public function test_a_caller_with_no_actor_is_refused(): void
    {
        $plan = $this->journal->owner()->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
        $this->app->make(CurrentActorSetter::class)->clear();

        $this->assertThrows(fn () => $this->runCommand(new RequestPlanReviewCommand($plan->id, [$this->owner()])));
        $this->assertSame(PlanStatus::Planned, $plan->refresh()->status);
        $planReviewEdition = PlanReviewEdition::query()->count();
        $this->assertSame(0, $planReviewEdition);
    }

    public function test_an_agent_named_as_reviewer_gets_the_review_on_its_stack(): void
    {
        $plan = $this->reviewersPlan();

        $this->journal->actAs('Owner')->run(new RequestPlanReviewCommand($plan->id, [
            $this->journal->actorCalled('Reviewer'),
            $this->journal->actorCalled('Ada'),
        ]));

        $this->journal
            ->stateOn(
                'Reviewer',
                $this->app->make(StateBuilder::class)->make(new PlanReviewStart($plan->id, $plan->number)),
                fn (StateHandle $reviewing) => $reviewing->steps([], fn (StateAssert $state) => $state->isOnTop()),
            );
    }

    public function test_a_review_with_only_a_user_as_reviewer_changes_no_stack(): void
    {
        $plan = $this->reviewersPlan();

        $this->journal->actAs('Owner')->run(
            new RequestPlanReviewCommand($plan->id, [$this->journal->actorCalled('Ada')]),
        );

        $on = $this->journal->sessionOf('Reviewer');
        $state = $this->app->make(StateBuilder::class)->make(new PlanReviewStart($plan->id, $plan->number));
        $this->journal->assertNoFrame(
            $on,
            $state,
        );
    }

    /**
     * @return Option<mixed>
     */
    public function runCommand(object $command): Option
    {
        return $this->app->make(CommandBus::class)->run($command);
    }

    /**
     * A plan with one phase holding one task, made by the owner.
     *
     * @return array{Plan, Task}
     */
    private function planWithTask(): array
    {
        $this->journal->owner();
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('Read', self::BRIEF);

        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release', title: 'Build the release page')
            ->withPlan('Release', fn (TestPlan $plan) => $plan
                ->addPhase('Reading')->withPhase('Reading', fn (TestPhase $phase) => $phase
                ->withTasks($task->assignmentIdentity())))
            ->planCalled('Release');

        return [
            $plan->refresh(),
            $task,
        ];
    }

    /**
     * A plan of the owner, whose agent Reviewer runs a session and whose user Ada does not.
     */
    private function reviewersPlan(): Plan
    {
        $this->journal->owner()->agent('Reviewer')->user('Ada');

        return $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
    }

    private function owner(): ActorReference
    {
        return $this->journal->actorCalled('Owner');
    }
}
