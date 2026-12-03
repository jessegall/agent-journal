<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSettledSubagent;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The journal stops the child's session bound to a job that ended, so a child that reported or was given up on uses no
 * tool any more; a job still open keeps its child running.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class StopSettledSubagentCommand extends Command
{
    public function __construct(public string $jobId) {}
}
