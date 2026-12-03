<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnLaunch;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/** @extends Command<bool> */
#[Entry(CommandEntry::DriverWorker)]
final readonly class ClaimTurnLaunchCommand extends Command
{
    public function __construct(public string $turnId) {}
}
