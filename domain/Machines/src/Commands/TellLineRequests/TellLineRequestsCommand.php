<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\TellLineRequests;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Raises the change of each press that waits for the program, so open pages show how it stands.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class TellLineRequestsCommand extends MachineCommand {}
