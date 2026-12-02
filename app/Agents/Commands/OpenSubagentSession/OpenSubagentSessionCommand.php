<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenSubagentSession;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal opens the session of a delegated job's child, bound to that job and the parent's session that issued
 * it, and hands the child its brief; a job whose child already has its live session keeps that one. It answers the
 * child's session.
 *
 * @extends Command<string>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class OpenSubagentSessionCommand extends Command
{
    public function __construct(public string $jobId) {}
}
