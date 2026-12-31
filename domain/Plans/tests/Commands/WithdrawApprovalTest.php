<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Commands\WithdrawApproval\WithdrawApprovalCommand;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Tests\Support\SeedsApprovals;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawApprovalCommand::class)]
final class WithdrawApprovalTest extends EngineTestCase
{
    use SeedsApprovals;

    public function test_the_signed_in_user_takes_a_yes_back(): void
    {
        $yes = $this->yesTo($this->record());

        $this->domain(PlansApi::class)->withdrawApproval($yes['approvalId']);

        $this->assertTrue(AheadApproval::query()->sole()->isWithdrawn());
    }

    public function test_an_agent_or_nobody_signed_in_takes_nothing_back(): void
    {
        $yes = $this->yesTo($this->record());
        $plans = $this->domain(PlansApi::class);
        $take = static fn () => $plans->withdrawApproval($yes['approvalId']);

        $this->current()->actAs($this->agent);

        $this->assertRefused('only_users_take_back', $take);

        $this->app['auth']->forgetGuards();

        $this->current()->actAs($this->user);

        $this->assertRefused('only_users_take_back', $take);

        $this->assertFalse(AheadApproval::query()->sole()->isWithdrawn());
    }

    public function test_a_started_plan_waits_again_and_no_next_task_starts(): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->startedPlan($yes);
        [$running, $next] = $plan->taskIds();

        $this->assertSame(PlanStatus::Started, $plan->status);

        $this->signedIn($this->user);
        $this->domain(PlansApi::class)->withdrawApproval($yes['approvalId']);

        $this->assertSame(PlanStatus::AwaitingApproval, $plan->refresh()->status);
        $this->assertTrue($plan->approved_by_actor_id->isEmpty());

        try {
            $this->startTask($next);

            $this->fail('The next task started.');
        } catch (DomainRefusal) {
        }

        $this->current()->actAs($this->agent);
        $this->dispatch(new UpdateTaskCommand($running, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $this->signedIn($this->user);
        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $this->assertSame(PlanStatus::Started, $plan->refresh()->status);
    }

    public function test_a_held_plan_whose_tasks_are_done_meanwhile_is_done_once_approved(): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->startedPlan($yes);

        $this->signedIn($this->user);

        $this->domain(PlansApi::class)->withdrawApproval($yes['approvalId']);

        foreach ($plan->taskIds() as $taskId) {
            $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        }

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $this->assertSame(PlanStatus::Completed, $plan->refresh()->status);
    }

    public function test_a_job_may_take_a_yes_back_as_that_only_removes_power(): void
    {
        $yes = $this->yesTo($this->record());

        $job = static function () use ($yes): void {
            app(PlansApi::class)->withdrawApproval($yes['approvalId']);
        };

        $this->app['auth']->forgetGuards();

        dispatch($job);

        $this->assertTrue(AheadApproval::query()->sole()->isWithdrawn());
    }

    public function test_an_unknown_yes_is_refused(): void
    {
        $this->record();

        $this->assertRefused(
            'approval_unknown',
            fn () => $this->domain(PlansApi::class)->withdrawApproval((string) Str::ulid()),
        );
    }
}
