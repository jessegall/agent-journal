<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AssignPlanWork;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Gives a plan or phase and every unfinished phase and task under it to one holder, in one repeatable-read transaction.
 * The unfinished phases and tasks under the plan are read without locking every row.
 *
 * @extends PlanCommand<AssignmentResult>
 */
#[HandledBy(AssignPlanWorkHandler::class)]
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class AssignPlanWorkCommand extends PlanCommand
{
    public function __construct(
        public RecordIdentity $root,
        public AssigneeIdentity $recipient,
    ) {}
}
