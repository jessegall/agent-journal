<?php

declare(strict_types=1);

namespace App\Sessions\Commands\SettleStopCheck;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Settles the stop attempt whose conditions ran under the run_limited order by the host's answer to it. Run by the
 * journal itself when the host answers or refuses the instruction (internal, not exported).
 *
 * @extends Command<void>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class SettleStopCheckCommand extends Command
{
    public function __construct(public string $instructionId) {}
}
