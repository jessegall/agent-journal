<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner sets an open run of a setup aside; it keeps its step for when it is started again.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class DismissSetupCommand extends Command
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
