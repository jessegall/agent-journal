<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\NoteSilentService;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Notes that the connection service has been silent too long.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class NoteSilentServiceCommand extends MachineCommand {}
