<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\ChooseSetupAction;

use App\Deprecated\Setups\SetupCommand;

/**
 * The owner makes one of the choices of the step their run is at, which moves the run to the step it leads to.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class ChooseSetupActionCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
        public string $choice,
    ) {}
}
