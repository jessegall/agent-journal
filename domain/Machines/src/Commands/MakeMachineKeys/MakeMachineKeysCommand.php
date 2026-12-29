<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\MakeMachineKeys;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Makes the journal's key and the order key, unless the journal has them.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class MakeMachineKeysCommand extends MachineCommand {}
