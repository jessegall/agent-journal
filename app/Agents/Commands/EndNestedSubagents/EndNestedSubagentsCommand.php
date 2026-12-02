<?php

declare(strict_types=1);

namespace App\Agents\Commands\EndNestedSubagents;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal ends every open job delegated under a job that ended, deepest first, as cancelled; it answers how many
 * it ended.
 *
 * @extends Command<int>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class EndNestedSubagentsCommand extends Command
{
    public function __construct(public string $jobId) {}
}
