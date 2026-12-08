<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UnassignPlanWork;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Releases a plan or phase and its unfinished work from the holder the caller saw, in one repeatable-read transaction.
 * The plan's unfinished descendants are read without locking all of their phase and task rows.
 *
 * @extends PlanCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(UnassignPlanWorkHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class UnassignPlanWorkCommand extends PlanCommand
{
    public function __construct(
        public RecordIdentity $root,
        public AssignmentReference $expectedRoot,
    ) {}
}
