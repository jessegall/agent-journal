<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopIdleDrivers;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The schedule stops every kept driver that idled to its deadline, so one whose delayed stop was lost or late still
 * stops, even with no work coming in.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(StopIdleDriversHandler::class)]
final readonly class StopIdleDriversCommand extends SessionCommand {}
