<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WithdrawApprovalsOfRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Support\AheadPlanSteps;

#[Handles(WithdrawApprovalsOfRecordCommand::class)]
final readonly class WithdrawApprovalsOfRecordHandler extends CommandHandler
{
    public function __construct(private AheadPlanSteps $ahead) {}

    /**
     * Takes them back, and holds the plans they approve.
     */
    public function handle(WithdrawApprovalsOfRecordCommand $command): void
    {
        $open = AheadApproval::query()->about($command->subject)->notWithdrawn()->limit(QueryLimit::RECORD_LIMIT);

        foreach ($open->get() as $approval) {
            $approval->withdraw();

            $this->ahead->holdPlanOf($approval);
        }
    }
}
