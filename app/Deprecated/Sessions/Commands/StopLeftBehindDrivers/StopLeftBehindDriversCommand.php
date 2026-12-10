<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopLeftBehindDrivers;

use App\Deprecated\Sessions\SessionCommand;

/**
 * A driver owner that starts stops every kept driver a previous owner left running: its provider ended with that
 * owner, so the turn it ran fails and its container goes. Only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class StopLeftBehindDriversCommand extends SessionCommand
{
}
