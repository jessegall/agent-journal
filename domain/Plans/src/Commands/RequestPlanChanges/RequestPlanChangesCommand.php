<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanChanges;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Sends the edition of a plan's review the decider read back with the changes asked for; the plan is Planned again
 * with the note. A repeat under the same key returns the first receipt.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[Authorize(PlanPolicy::class, AccessType::Admin)]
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
