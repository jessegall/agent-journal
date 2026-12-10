<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\DismissSetup;

use App\Deprecated\Setups\SetupCommand;

/**
 * The owner sets an open run of a setup aside; it keeps its step for when it is started again.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class DismissSetupCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
