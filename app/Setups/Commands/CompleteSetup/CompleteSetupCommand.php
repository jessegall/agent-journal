<?php

declare(strict_types=1);

namespace App\Setups\Commands\CompleteSetup;

use App\Setups\SetupCommand;

/**
 * The owner finishes a setup from its last step.
 *
 * @extends SetupCommand<null>
 */
final readonly class CompleteSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
