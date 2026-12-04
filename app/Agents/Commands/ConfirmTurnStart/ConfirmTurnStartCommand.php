<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class ConfirmTurnStartCommand extends Command
{
    public function __construct(public string $turnId, public string $containerId) {}
}
