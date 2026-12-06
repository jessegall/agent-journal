<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ReserveContainerStartCommand extends Command
{
    public function __construct(public string $turnId) {}
}
