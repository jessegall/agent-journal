<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner starts a setup over from its first step.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class RestartSetupCommand extends Command
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
