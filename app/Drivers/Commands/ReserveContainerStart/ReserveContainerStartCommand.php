<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverCommand;

/**
 * @extends DriverCommand<bool>
 */
#[HandledBy(ReserveContainerStartHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'container start reservation')]
final readonly class ReserveContainerStartCommand extends DriverCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $digest) {}
}
