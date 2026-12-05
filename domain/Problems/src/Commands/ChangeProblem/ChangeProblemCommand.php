<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ChangeProblem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use Domain\Problems\Contracts\ProblemChange;
use Domain\Problems\Policies\ProblemPolicy;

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
        public ProblemChange $change,
    ) {}
}
