<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSubagent;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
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
