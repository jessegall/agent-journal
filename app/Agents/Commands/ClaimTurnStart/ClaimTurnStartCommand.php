<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ClaimTurnStartCommand extends Command
{
    public function __construct(public string $turnId) {}
}
