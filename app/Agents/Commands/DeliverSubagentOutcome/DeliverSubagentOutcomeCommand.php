<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverSubagentOutcome;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal notifies the parent's issuing session that a job it delegated ended, as work kept under the job's outcome
 * origin; a parent whose issuing session ended reads the result itself.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class DeliverSubagentOutcomeCommand extends Command
{
    public function __construct(public string $jobId) {}
}
