<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner starts a setup over from its first step.
 *
 * @extends SetupCommand<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Update)]
final readonly class RestartSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
