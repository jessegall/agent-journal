<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RemoveStoppingDrivers;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The driver owner removes the containers of the kept drivers told to stop, right after a stop and on a steady pass,
 * so a removal Docker could not make is tried again; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(RemoveStoppingDriversHandler::class)]
final readonly class RemoveStoppingDriversCommand extends SessionCommand {}
