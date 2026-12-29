<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\HearConnectionService;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Notes that the connection service made contact just now.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class HearConnectionServiceCommand extends MachineCommand {}
