<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\CompleteSetup;

use App\Deprecated\Setups\SetupCommand;

/**
 * The owner finishes a setup from its last step.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class CompleteSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
