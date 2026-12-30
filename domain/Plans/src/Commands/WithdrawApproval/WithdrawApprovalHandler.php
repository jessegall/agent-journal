<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WithdrawApproval;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Support\AheadPlanSteps;
use Domain\Plans\Support\ApproverReader;

#[Handles(WithdrawApprovalCommand::class)]
final readonly class WithdrawApprovalHandler extends CommandHandler
{
    public function __construct(private ApproverReader $approvers, private AheadPlanSteps $ahead) {}

    /**
     * Takes the yes back, and holds the plan it approves.
     */
    public function handle(WithdrawApprovalCommand $command): void
    {
        $this->approvers->assertMayTakeBack();

        $found = Option::fromValue(AheadApproval::query()->find($command->approvalId));
        $approval = $found->getOrThrow(PlanRefused::approvalUnknown());

        $approval->withdraw();

        $this->ahead->holdPlanOf($approval);
    }
}
