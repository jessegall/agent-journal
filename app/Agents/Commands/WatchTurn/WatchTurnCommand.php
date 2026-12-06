<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The queue worker looks at a running turn once; the answer is whether its container still runs.
 *
 * @extends Command<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class WatchTurnCommand extends Command
{
    public function __construct(public string $turnId) {}
}
