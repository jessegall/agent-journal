<?php

declare(strict_types=1);

namespace App\Drivers\Commands\RemoveLeftBehindContainers;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverCommand;

/**
 * The schedule removes every agent container an hour old whose session does not run here, such as one a session of
 * another journal on the same engine left behind; a younger one may belong to a session still starting.
 *
 * @extends DriverCommand<null>
 */
#[HandledBy(RemoveLeftBehindContainersHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'left behind containers')]
final readonly class RemoveLeftBehindContainersCommand extends DriverCommand {}
