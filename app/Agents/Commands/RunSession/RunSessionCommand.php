<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker runs an agent's live session with a prompt; a session that ended or whose run still goes gets none.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class RunSessionCommand extends Command
{
    public function __construct(public string $agentId, public string $prompt) {}
}
