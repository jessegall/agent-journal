<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopDepartingSessions;

use App\Sessions\SessionCommand;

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
