<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker looks at a session's turn once; the answer is whether its container still runs.
 *
 * @extends Command<bool>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class WatchTurnCommand extends Command
{
    public function __construct(public string $sessionId) {}
}
