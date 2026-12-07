<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner starts a setup over from its first step.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(RestartSetupHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class RestartSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
