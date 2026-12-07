<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetupRun;

use App\Bus\Attributes\HandledBy;
use App\Setups\SetupCommand;

/**
 * Enters one setup run. Only ChooseSetupAction, ChooseSetupRepository, ConfirmSetupFolder run it.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(EnterSetupRunHandler::class)]
final readonly class EnterSetupRunCommand extends SetupCommand
{
    public function __construct(public string $setupRunId, public string $stepKey) {}
}
