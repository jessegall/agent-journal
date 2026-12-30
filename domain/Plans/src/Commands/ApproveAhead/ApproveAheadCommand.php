<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApproveAhead;

use App\Engine\Records\RecordReference;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Resources\AheadApprovalResource;

/**
 * Keeps the signed-in user's yes, about a record, to a plan that is not written yet.
 *
 * @extends PlanCommand<AheadApprovalResource>
 */
final readonly class ApproveAheadCommand extends PlanCommand
{
    public function __construct(public RecordReference $subject) {}
}
