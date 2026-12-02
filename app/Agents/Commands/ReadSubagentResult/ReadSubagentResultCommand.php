<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReadSubagentResult;

use App\Agents\Data\SubagentResultData;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * A parent reads the result of a job it delegated: pending while the job is open, its outcome once it ended, and only
 * an ended result counts as read. Sent again under the same key it answers what it answered first.
 *
 * @extends Command<SubagentResultData>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Read)]
final readonly class ReadSubagentResultCommand extends Command
{
    public function __construct(public string $jobId) {}
}
