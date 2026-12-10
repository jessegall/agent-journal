<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ReassignPlanWork;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Moves a plan or phase and its unfinished work from the holder the caller saw to another, in one repeatable-read
 * transaction. The plan's unfinished descendants are read without locking all of their phase and task rows.
 *
 * @extends PlanCommand<AssignmentResult>
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(PlanPolicy::class, AccessType::Update)]
final readonly class ReassignPlanWorkCommand extends PlanCommand
{
    public function __construct(
        public RecordIdentity $root,
        public AssignmentReference $expectedRoot,
        public AssigneeIdentity $recipient,
    ) {}
}
