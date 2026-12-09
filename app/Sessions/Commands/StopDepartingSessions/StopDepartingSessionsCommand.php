<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopDepartingSessions;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The schedule queues the driver stop of every session that is departing, so one whose stop was lost still ends.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(StopDepartingSessionsHandler::class)]
final readonly class StopDepartingSessionsCommand extends SessionCommand {}
