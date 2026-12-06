<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use App\Sessions\SessionCommand;

/**
 * @extends SessionCommand<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FinishSessionStopCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}
