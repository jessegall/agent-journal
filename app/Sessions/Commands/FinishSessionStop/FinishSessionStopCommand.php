<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FinishSessionStopCommand extends Command
{
    public function __construct(public string $sessionId) {}
}
