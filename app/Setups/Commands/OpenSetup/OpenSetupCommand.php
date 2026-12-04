<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner opens a run of a setup: one set aside opens again at the step it held.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class OpenSetupCommand extends Command
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
