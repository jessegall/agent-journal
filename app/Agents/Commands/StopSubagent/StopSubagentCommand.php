<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSubagent;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * A parent stops a job it delegated: the job ends as cancelled unless it already ended, and its child's session is
 * stopped once that commits. The answer is the outcome the job holds.
 *
 * @extends Command<string>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class StopSubagentCommand extends Command
{
    public function __construct(public string $jobId) {}
}
