<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Listeners\WithdrawApprovalsOfDeletedRecord;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\SeedsApprovals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawApprovalsOfDeletedRecord::class)]
final class WithdrawApprovalsOfDeletedRecordTest extends EngineTestCase
{
    use SeedsApprovals;

    public function test_a_plan_approved_by_a_yes_about_a_deleted_record_waits_again(): void
    {
        $record = $this->record();
        $plan = $this->written($this->agent, $this->yesTo($record));

        $this->dispatch(new DeletePlanCommand($record->id));

        $this->assertSame(PlanStatus::AwaitingApproval, Plan::query()->findOrFail($plan->id)->status);
    }

    public function test_a_yes_about_a_deleted_record_writes_no_plan(): void
    {
        $record = $this->record();
        $yes = $this->yesTo($record);

        $this->dispatch(new DeletePlanCommand($record->id));

        $this->assertRefused('approval_withdrawn', fn () => $this->written($this->agent, $yes));
    }
}
