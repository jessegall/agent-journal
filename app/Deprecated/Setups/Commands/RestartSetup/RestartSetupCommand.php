<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\RestartSetup;

use App\Deprecated\Setups\SetupCommand;

/**
 * The owner starts a setup over from its first step.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class RestartSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
