<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Setups\SetupCommand;

/**
 * The owner opens a run of a setup: one set aside opens again at the step it held.
 *
 * @extends SetupCommand<null>
 */
final readonly class OpenSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
