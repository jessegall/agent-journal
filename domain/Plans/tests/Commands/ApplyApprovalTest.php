<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Plans\Commands\ApplyApproval\ApplyApprovalCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\SeedsApprovals;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(ApplyApprovalCommand::class)]
final class ApplyApprovalTest extends EngineTestCase
{
    use SeedsApprovals;
    use SeedsBookmarks;

    public function test_the_first_plan_written_with_a_yes_starts_approved_by_that_user(): void
    {
        $record = $this->record();

        $plan = $this->written($this->agent, $this->yesTo($record));

        $this->assertApprovedByUser($plan);
    }

    public function test_a_second_plan_is_refused_and_not_written(): void
    {
        $yes = $this->yesTo($this->record());

        $this->written($this->agent, $yes);

        $plans = Plan::query()->count();

        $this->assertRefused('approval_used', fn () => $this->written($this->agent, $yes));
        $this->assertSame($plans, Plan::query()->count());
    }

    public function test_a_yes_that_was_taken_back_writes_no_plan(): void
    {
        $yes = $this->yesTo($this->record());

        $this->domain(PlansApi::class)->withdrawApproval($yes->approvalId);

        $this->assertRefused('approval_withdrawn', fn () => $this->written($this->agent, $yes));
    }

    public function test_a_yes_about_another_record_writes_no_plan(): void
    {
        $record = $this->record();
        $yes = $this->yesTo($record);
        $other = new ApprovedAhead($yes->approvalId, RecordReference::to(Plan::class, $this->written($this->agent)->id));

        $this->signedIn($this->user);

        $this->assertRefused('approval_of_another_record', fn () => $this->written($this->agent, $other));
    }

    public function test_an_agent_that_may_not_work_on_the_record_writes_no_plan_with_the_yes(): void
    {
        $yes = $this->yesTo($this->record());

        $this->actor();

        $stranger = $this->agentActor();

        $this->assertRefused('approval_not_for_agent', fn () => $this->written($stranger, $yes));
    }

    public function test_a_user_is_no_agent_to_write_with_the_yes(): void
    {
        $yes = $this->yesTo($this->record());

        $this->assertRefused('approval_not_for_agent', fn () => $this->written($this->user, $yes));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_work_added_with_the_yes_leaves_the_plan_approved(bool $asPhases): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->written($this->agent, $yes);

        $this->assertApprovedByUser($this->grown($plan, $yes, $asPhases));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_work_added_after_the_yes_was_taken_back_waits_for_a_user(bool $asPhases): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->written($this->agent, $yes);

        $this->signedIn($this->user);
        $this->domain(PlansApi::class)->withdrawApproval($yes->approvalId);

        $this->assertWaits($this->grown($plan, $yes, $asPhases));
    }

    public function test_the_yes_of_a_deleted_user_writes_no_plan(): void
    {
        $yes = $this->yesTo($this->record());

        $this->deleteUser($this->user);

        $this->assertRefused('approval_giver_gone', fn () => $this->written($this->agent, $yes));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_work_added_with_the_yes_of_a_deleted_user_waits(bool $isStarted): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $isStarted ? $this->startedPlan($yes) : $this->written($this->agent, $yes);
        $planId = $plan->id;

        $this->deleteUser($this->user);

        $this->assertWaits($this->grownById($planId, $yes, true));
    }

    public function test_a_record_without_a_policy_approves_nothing(): void
    {
        $this->record();

        $bookmark = RecordReference::to(Bookmark::class, $this->bookmark()->id);
        $yes = $this->yesTo($bookmark);

        $this->assertRefused('approval_not_for_agent', fn () => $this->written($this->agent, $yes));
    }

    public function test_an_old_yes_does_not_return_after_another_user_approved_the_plan(): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->written($this->agent, $yes);
        $other = $this->actor();

        foreach ([PlanStatus::Draft, PlanStatus::AwaitingApproval, PlanStatus::Approved] as $status) {
            $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus($status)));
        }

        $this->assertNotSame($this->user->actorId(), $other->actorId());
        $this->assertWaits($this->grown($plan, $yes, true));
    }

    public function test_the_yes_of_another_plan_adds_nothing(): void
    {
        $record = $this->record();
        $yes = $this->yesTo($record);

        $this->written($this->agent, $yes);

        $other = $this->written($this->agent);

        $this->assertRefused('approval_used', fn () => $this->grown($other, $yes, true));
    }

    public function test_a_plan_a_user_set_back_to_draft_is_not_approved_again(): void
    {
        $yes = $this->yesTo($this->record());
        $plan = $this->written($this->agent, $yes);

        $this->signedIn($this->user);

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Draft)));

        $added = $this->grown($plan, $yes, true);

        $this->assertSame(PlanStatus::Draft, $added->status);
        $this->assertTrue($added->approvedByActorId->isEmpty());
    }

    private function grown(PlanContract $plan, ApprovedAhead $yes, bool $asPhases): PlanContract
    {
        return $this->grownById($plan->id, $yes, $asPhases);
    }

    private function grownById(string $planId, ApprovedAhead $yes, bool $asPhases): PlanContract
    {
        $this->app['auth']->forgetGuards();

        $plans = $this->domain(PlansApi::class);
        $task = new PlannedTask('Tell it', 'Do it.');
        $ahead = Option::fromValue($yes);

        if ($asPhases) {
            $phase = new PlannedPhase('Report', 'It is told.', [$task]);

            return $plans->addPhases($planId, 'none', [$phase], ahead: $ahead);
        }

        $phaseId = Plan::query()->findOrFail($planId)->phases()->inOrder()->firstOrFail()->id;

        return $plans->addTasks($planId, $phaseId, 'none', [$task], ahead: $ahead);
    }

    private function assertApprovedByUser(PlanContract $plan): void
    {
        $this->assertContains($plan->status, [PlanStatus::Approved, PlanStatus::Started]);
        $this->assertSame($this->user->actorId(), $plan->approvedByActorId->getOrElse(''));
    }

    private function assertWaits(PlanContract $plan): void
    {
        $this->assertSame(PlanStatus::AwaitingApproval, $plan->status);
        $this->assertTrue($plan->approvedByActorId->isEmpty());
    }
}
