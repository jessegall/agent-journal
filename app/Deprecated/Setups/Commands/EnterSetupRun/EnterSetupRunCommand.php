<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\EnterSetupRun;

use App\Deprecated\Setups\SetupCommand;

/**
 * Enters one setup run. Only ChooseSetupAction, ChooseSetupRepository, ConfirmSetupFolder run it.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class EnterSetupRunCommand extends SetupCommand
{
    public function __construct(public string $setupRunId, public string $stepKey) {}
}
