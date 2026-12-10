<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopDepartingSessions;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The schedule queues the driver stop of every session that is departing, so one whose stop was lost still ends.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class StopDepartingSessionsCommand extends SessionCommand
{
}
