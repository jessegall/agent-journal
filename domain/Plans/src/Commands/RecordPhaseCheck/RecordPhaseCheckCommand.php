<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseCheck;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * An agent or a user records the validated result of a check on a phase; only a current receipt newer than the
 * phase's last task change is accepted.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[HandledBy(RecordPhaseCheckHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class RecordPhaseCheckCommand extends PlanCommand
{
    public function __construct(public string $phaseId, public string $runId, public string $receiptId) {}
}
