<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner opens a run of a setup: one set aside opens again at the step it held.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(OpenSetupHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class OpenSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
