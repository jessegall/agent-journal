<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyPlanGraph;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Command;
use Domain\Plans\Policies\PlanPolicy;

/**
 * The planner applies the waits suggested for a plan's tasks, as one version-checked change, and can undo it after.
 *
 * @extends Command<null>
 */
#[Authorize(PlanPolicy::class, AccessType::Edit)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class ApplyPlanGraphCommand extends Command
{
    public function __construct(public string $planId) {}
}
