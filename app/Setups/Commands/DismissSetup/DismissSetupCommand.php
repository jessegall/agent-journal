<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner sets an open run of a setup aside; it keeps its step for when it is started again.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(DismissSetupHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class DismissSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
