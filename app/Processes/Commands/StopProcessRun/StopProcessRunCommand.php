<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopProcessRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Policies\ProcessPolicy;

/**
 * A user, or the actor who runs it, stops a run: no further segment starts, and what was captured stays readable.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class StopProcessRunCommand extends Command
{
    public function __construct(public string $runId, public string $reason) {}
}
