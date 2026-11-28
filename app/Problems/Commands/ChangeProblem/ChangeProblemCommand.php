<?php

declare(strict_types=1);

namespace App\Problems\Commands\ChangeProblem;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\ProblemPolicy;
use App\Problems\Enums\ProblemBulkAction;
use App\Problems\Values\ProblemRowAction;
use App\Support\Command;

/**
 * The owner fixes, auto-fixes, hides or shows again one problem they saw, or fixes or shows all at once; a replay
 * of the same request answers what the first did.
 *
 * @extends Command<null>
 */
#[RetainedActorRequestKey]
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class ChangeProblemCommand extends Command
{
    public function __construct(
        public ProblemRowAction|ProblemBulkAction $change,
    ) {}
}
