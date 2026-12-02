<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopLeftoverProcesses;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\CommandRules\Policies\ProcessAdministrationPolicy;
use App\Support\Command;

/**
 * A user asks that whatever of a lost run still runs on its host is stopped: its supervisor, when it reconnects,
 * starts nothing more and stops.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class StopLeftoverProcessesCommand extends Command
{
    public function __construct(public string $runId) {}
}
