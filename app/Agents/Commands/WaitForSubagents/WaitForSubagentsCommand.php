<?php

declare(strict_types=1);

namespace App\Agents\Commands\WaitForSubagents;

use App\Agents\Data\SubagentResultsData;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Support\Command;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A parent waits on jobs it delegated: it answers each job's result in the order asked, pending ones included, and
 * while any still runs the parent is held from stopping until they all ended. Reading here acknowledges nothing.
 *
 * @extends Command<SubagentResultsData>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Read)]
final readonly class WaitForSubagentsCommand extends Command
{
    /**
     * The most jobs one wait covers.
     */
    public const int JOB_LIMIT = 8;

    /**
     * @param  list<string>  $jobIds
     */
    public function __construct(#[Min(1), Max(self::JOB_LIMIT)]
        public array $jobIds) {}
}
