<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanChanges;

use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;

/**
 * Sends the edition of a plan's review the decider read back with the changes asked for; the plan is Planned again
 * with the note. A repeat under the same key returns the first receipt.
 *
 * @extends PlanCommand<RecordIdentity>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class RequestPlanChangesCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $editionNumber,
        public string $requestKey,
        public string $reason,
    ) {}
}
