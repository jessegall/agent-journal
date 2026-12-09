<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopLeftBehindDrivers;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * A driver owner that starts stops every kept driver a previous owner left running: its provider ended with that
 * owner, so the turn it ran fails and its container goes. Only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(StopLeftBehindDriversHandler::class)]
final readonly class StopLeftBehindDriversCommand extends SessionCommand {}
