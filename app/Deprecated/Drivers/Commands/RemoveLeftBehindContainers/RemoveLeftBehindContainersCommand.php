<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Commands\RemoveLeftBehindContainers;

use App\Deprecated\Drivers\DriverCommand;

/**
 * The schedule removes every agent container an hour old whose session does not run here, such as one a session of
 * another journal on the same engine left behind; a younger one may belong to a session still starting.
 *
 * @extends DriverCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveLeftBehindContainersCommand extends DriverCommand
{
}
