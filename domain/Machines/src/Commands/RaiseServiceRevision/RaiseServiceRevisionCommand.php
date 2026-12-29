<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RaiseServiceRevision;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Raises the revision of what the connection service is told.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class RaiseServiceRevisionCommand extends MachineCommand {}
