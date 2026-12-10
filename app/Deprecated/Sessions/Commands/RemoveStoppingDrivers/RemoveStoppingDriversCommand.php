<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\RemoveStoppingDrivers;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The driver owner removes the containers of the kept drivers told to stop, right after a stop and on a steady pass,
 * so a removal Docker could not make is tried again; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveStoppingDriversCommand extends SessionCommand
{
}
