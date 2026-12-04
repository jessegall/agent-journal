<?php

declare(strict_types=1);

namespace App\Setups\Commands\CompleteSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner finishes a setup from its last step.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class CompleteSetupCommand extends Command
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
