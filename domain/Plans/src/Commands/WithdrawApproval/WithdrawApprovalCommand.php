<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WithdrawApproval;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Plans\Commands\PlanCommand;

/**
 * Takes back a yes given ahead, as the signed-in user.
 *
 * @extends PlanCommand<null>
 */
#[Atomic]
final readonly class WithdrawApprovalCommand extends PlanCommand
{
    public function __construct(public string $approvalId) {}
}
