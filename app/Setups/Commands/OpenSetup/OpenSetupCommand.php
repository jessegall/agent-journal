<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner opens a run of a setup: one set aside opens again at the step it held.
 *
 * @extends SetupCommand<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Update)]
final readonly class OpenSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
