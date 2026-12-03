<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UndoPlanGraph;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Command;
use Domain\Plans\Policies\PlanPolicy;

/**
 * The planner undoes their last apply of a plan's waits, while no one changed the waits since.
 *
 * @extends Command<null>
 */
#[Authorize(PlanPolicy::class, AccessType::Edit)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class UndoPlanGraphCommand extends Command
{
    public function __construct(public string $planId) {}
}
