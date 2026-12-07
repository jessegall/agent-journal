<?php

declare(strict_types=1);

namespace App\Setups\Commands\CompleteSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner finishes a setup from its last step.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(CompleteSetupHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class CompleteSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
